<#
.SYNOPSIS
    Crée les machines virtuelles de la maquette Vigie dans VirtualBox (Windows), en deux étapes.

.DESCRIPTION
    Étape 1 (sans option) :
      - pfsense        : 1 Go, 3 cartes (NAT = WAN, host-only = ADMIN, réseau interne = SERVEURS)
      - debian-modele  : 1 Go, carte NAT (accès Internet pour l'installation de Debian netinst)
    On installe ces deux VM, puis on éteint debian-modele.

    Étape 2 (-Cloner) : debian-modele est cloné, sans rien retélécharger :
      - srv-supervision : 2 Go, 2 processeurs, réseau ADMIN (Zabbix)
      - srv-web         : 1 Go, réseau SERVEURS
      - srv-fichiers    : 1 Go, réseau SERVEURS (avec -AvecServeurFichiers)
    Sur chaque clone, lancer ensuite preparer-clone.sh (nom, adresse IP, passerelle).

    Relancer le script ne recrée pas une VM qui existe déjà.

.EXAMPLE
    .\creer-maquette.ps1 -IsoPfsense D:\ISO\pfSense-CE-2.7.2-RELEASE-amd64.iso -IsoDebian D:\ISO\debian-13.8.0-amd64-netinst.iso
    .\creer-maquette.ps1 -Cloner
#>
param(
    [string] $IsoPfsense,
    [string] $IsoDebian,
    [switch] $Cloner,
    [string] $CarteHostOnly = 'VirtualBox Host-Only Ethernet Adapter',
    [string] $ReseauInterne = 'intnet-serveurs',
    [switch] $AvecServeurFichiers
)

$ErrorActionPreference = 'Stop'
$vbm = Join-Path $env:VBOX_MSI_INSTALL_PATH 'VBoxManage.exe'
if (-not (Test-Path $vbm)) { $vbm = 'C:\Program Files\Oracle\VirtualBox\VBoxManage.exe' }

# VBoxManage écrit sa barre de progression (0%...100%) sur la sortie d'erreur : on ne juge que son code de retour
function VBox {
    $avant = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    $sortie = & $vbm @args 2>&1 | ForEach-Object { "$_" }
    $code = $LASTEXITCODE
    $ErrorActionPreference = $avant
    if ($code -ne 0) { throw "VBoxManage $($args -join ' ') a échoué : $($sortie -join ' ')" }
    $sortie | Where-Object { $_ -notmatch '^0%\.\.\.' }
}
function Existe([string] $Nom) { return [bool]((& $vbm list vms) -match "^`"$Nom`"") }

function Configurer-Carte([string] $Nom, [int] $Numero, [string] $Type) {
    switch ($Type) {
        'nat'      { VBox modifyvm $Nom "--nic$Numero" nat }
        'hostonly' { VBox modifyvm $Nom "--nic$Numero" hostonly "--hostonlyadapter$Numero" $CarteHostOnly }
        'intnet'   { VBox modifyvm $Nom "--nic$Numero" intnet "--intnet$Numero" $ReseauInterne }
    }
    VBox modifyvm $Nom "--nictype$Numero" 82540EM   # Intel PRO/1000 : reconnu par pfSense (em0...) et Debian (enp0s3...)
}

function Nouvelle-VM {
    param([string] $Nom, [string] $OsType, [int] $RamMo, [int] $Cpu, [int] $DisqueGo, [string] $Iso, [string[]] $Cartes)

    if (Existe $Nom) { Write-Host "  $Nom existe déjà : ignorée."; return }

    Write-Host "  Création de $Nom ($RamMo Mo, $DisqueGo Go)..."
    VBox createvm --name $Nom --ostype $OsType --register | Out-Null
    VBox modifyvm $Nom --memory $RamMo --cpus $Cpu --vram 16 --graphicscontroller vmsvga `
        --boot1 disk --boot2 dvd --boot3 none --boot4 none --audio-enabled off --usb-ohci off

    for ($i = 0; $i -lt $Cartes.Count; $i++) { Configurer-Carte $Nom ($i + 1) $Cartes[$i] }

    $disque = Join-Path $script:dossierVM "$Nom\$Nom.vdi"
    VBox createmedium disk --filename $disque --size ($DisqueGo * 1024) --format VDI | Out-Null
    VBox storagectl $Nom --name SATA --add sata --controller IntelAhci --portcount 2
    VBox storageattach $Nom --storagectl SATA --port 0 --device 0 --type hdd --medium $disque
    VBox storageattach $Nom --storagectl SATA --port 1 --device 0 --type dvddrive --medium $Iso
}

function Nouveau-Clone([string] $Nom, [int] $RamMo, [int] $Cpu, [string] $Reseau) {
    if (Existe $Nom) { Write-Host "  $Nom existe déjà : ignoré."; return }

    Write-Host "  Clonage de debian-modele en $Nom..."
    # Les clones reçoivent de nouvelles adresses MAC (comportement par défaut de clonevm)
    VBox clonevm debian-modele --name $Nom --register --mode machine | Out-Null
    VBox modifyvm $Nom --memory $RamMo --cpus $Cpu
    Configurer-Carte $Nom 1 $Reseau
    VBox storageattach $Nom --storagectl SATA --port 1 --device 0 --type dvddrive --medium emptydrive
}

# Le réseau ADMIN doit être 192.168.10.0/24, avec le PC hôte en 192.168.10.254
$carte = (& $vbm list hostonlyifs | Out-String) -split "(\r?\n){2,}" | Where-Object { $_ -match [regex]::Escape("Name:            $CarteHostOnly") }
if (-not $carte) { throw "Carte host-only « $CarteHostOnly » introuvable (VBoxManage list hostonlyifs)." }
if ($carte -notmatch 'IPAddress:\s+192\.168\.10\.254') {
    Write-Warning "La carte « $CarteHostOnly » n'est pas en 192.168.10.254."
    Write-Warning "Dans un PowerShell administrateur :"
    Write-Warning "  & '$vbm' hostonlyif ipconfig '$CarteHostOnly' --ip 192.168.10.254 --netmask 255.255.255.0"
}

$script:dossierVM = ((& $vbm list systemproperties) | Select-String 'Default machine folder:\s+(.+)$').Matches[0].Groups[1].Value.Trim()

if ($Cloner) {
    if (-not (Existe 'debian-modele')) { throw "debian-modele n'existe pas : lancer d'abord l'étape 1." }
    if ((& $vbm showvminfo debian-modele --machinereadable) -match '^VMState="running"') {
        throw "Éteindre debian-modele avant de le cloner (sudo poweroff dans la VM)."
    }

    Write-Host "Étape 2 : clonage des serveurs"
    Nouveau-Clone 'srv-supervision' 2048 2 'hostonly'
    Nouveau-Clone 'srv-web' 1024 1 'intnet'
    if ($AvecServeurFichiers) { Nouveau-Clone 'srv-fichiers' 1024 1 'intnet' }

    Write-Host ""
    Write-Host "Terminé. Démarrer chaque clone et lancer, en tant qu'administrateur :"
    Write-Host "  srv-supervision : sudo bash preparer-clone.sh srv-supervision 192.168.10.20/24 192.168.10.1"
    Write-Host "  srv-web         : sudo bash preparer-clone.sh srv-web 192.168.20.10/24 192.168.20.1"
    if ($AvecServeurFichiers) { Write-Host "  srv-fichiers    : sudo bash preparer-clone.sh srv-fichiers 192.168.20.12/24 192.168.20.1" }
    return
}

foreach ($iso in $IsoPfsense, $IsoDebian) {
    if (-not $iso -or -not (Test-Path $iso)) { throw "ISO introuvable : « $iso ». Préciser -IsoPfsense et -IsoDebian." }
    if ($iso -like '*.gz') { throw "Décompresser d'abord $iso (l'ISO pfSense est livrée en .iso.gz)." }
}

Write-Host "Étape 1 : création de pfsense et du modèle Debian"
Nouvelle-VM -Nom 'pfsense'       -OsType 'FreeBSD_64' -RamMo 1024 -Cpu 1 -DisqueGo 8  -Iso $IsoPfsense -Cartes nat, hostonly, intnet
Nouvelle-VM -Nom 'debian-modele' -OsType 'Debian_64'  -RamMo 1024 -Cpu 1 -DisqueGo 20 -Iso $IsoDebian  -Cartes nat

Write-Host ""
Write-Host "Terminé. Installer pfsense, puis debian-modele (voir infra/01-maquette-reseau.md)."
Write-Host "Ensuite : éteindre debian-modele et lancer  .\creer-maquette.ps1 -Cloner"
