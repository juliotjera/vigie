<#
.SYNOPSIS
    Crée les machines virtuelles de la maquette Vigie dans VirtualBox (Windows).

.DESCRIPTION
    - pfsense          : 1 Go, 3 cartes (NAT = WAN, host-only = ADMIN, réseau interne = SERVEURS)
    - srv-supervision  : 2 Go, réseau ADMIN (Zabbix)
    - srv-web          : 1 Go, réseau SERVEURS
    - srv-fichiers     : 1 Go, réseau SERVEURS (avec -AvecServeurFichiers)
    Les ISO sont insérées dans le lecteur virtuel : il reste à démarrer chaque VM et à suivre l'installateur.
    Relancer le script ne recrée pas une VM qui existe déjà.

.EXAMPLE
    .\creer-maquette.ps1 -IsoPfsense D:\ISO\pfSense-CE-2.7.2-RELEASE-amd64.iso -IsoUbuntu D:\ISO\ubuntu-24.04.3-live-server-amd64.iso
#>
param(
    [Parameter(Mandatory)] [string] $IsoPfsense,
    [Parameter(Mandatory)] [string] $IsoUbuntu,
    [string] $CarteHostOnly = 'VirtualBox Host-Only Ethernet Adapter',
    [string] $ReseauInterne = 'intnet-serveurs',
    [switch] $AvecServeurFichiers
)

$ErrorActionPreference = 'Stop'
$vbm = Join-Path $env:VBOX_MSI_INSTALL_PATH 'VBoxManage.exe'
if (-not (Test-Path $vbm)) { $vbm = 'C:\Program Files\Oracle\VirtualBox\VBoxManage.exe' }

function VBox { & $vbm @args; if ($LASTEXITCODE -ne 0) { throw "VBoxManage $($args -join ' ') a échoué" } }

foreach ($iso in $IsoPfsense, $IsoUbuntu) {
    if (-not (Test-Path $iso)) { throw "ISO introuvable : $iso" }
}

# Le réseau ADMIN doit être 192.168.10.0/24, avec le PC hôte en 192.168.10.254
$carte = (& $vbm list hostonlyifs | Out-String) -split "(\r?\n){2,}" | Where-Object { $_ -match [regex]::Escape("Name:            $CarteHostOnly") }
if (-not $carte) { throw "Carte host-only « $CarteHostOnly » introuvable (VBoxManage list hostonlyifs)." }
if ($carte -notmatch 'IPAddress:\s+192\.168\.10\.254') {
    Write-Warning "La carte « $CarteHostOnly » n'est pas en 192.168.10.254."
    Write-Warning "Dans un PowerShell administrateur :"
    Write-Warning "  & '$vbm' hostonlyif ipconfig '$CarteHostOnly' --ip 192.168.10.254 --netmask 255.255.255.0"
}

$dossierVM = ((& $vbm list systemproperties) | Select-String 'Default machine folder:\s+(.+)$').Matches[0].Groups[1].Value.Trim()

function Nouvelle-VM {
    param([string] $Nom, [string] $OsType, [int] $RamMo, [int] $Cpu, [int] $DisqueGo, [string] $Iso, [string[]] $Cartes)

    if ((& $vbm list vms) -match "^`"$Nom`"") {
        Write-Host "  $Nom existe déjà : ignorée."
        return
    }

    Write-Host "  Création de $Nom ($RamMo Mo, $DisqueGo Go)..."
    VBox createvm --name $Nom --ostype $OsType --register | Out-Null
    VBox modifyvm $Nom --memory $RamMo --cpus $Cpu --vram 16 --graphicscontroller vmsvga `
        --boot1 disk --boot2 dvd --boot3 none --boot4 none --audio-enabled off --usb-ohci off

    $i = 1
    foreach ($c in $Cartes) {
        switch -Regex ($c) {
            '^nat$'      { VBox modifyvm $Nom "--nic$i" nat }
            '^hostonly$' { VBox modifyvm $Nom "--nic$i" hostonly "--hostonlyadapter$i" $CarteHostOnly }
            '^intnet$'   { VBox modifyvm $Nom "--nic$i" intnet "--intnet$i" $ReseauInterne }
        }
        VBox modifyvm $Nom "--nictype$i" 82540EM   # Intel PRO/1000 : reconnu par pfSense (em0, em1...)
        $i++
    }

    $disque = Join-Path $dossierVM "$Nom\$Nom.vdi"
    VBox createmedium disk --filename $disque --size ($DisqueGo * 1024) --format VDI | Out-Null
    VBox storagectl $Nom --name SATA --add sata --controller IntelAhci --portcount 2
    VBox storageattach $Nom --storagectl SATA --port 0 --device 0 --type hdd --medium $disque
    VBox storageattach $Nom --storagectl SATA --port 1 --device 0 --type dvddrive --medium $Iso
}

Write-Host "Création de la maquette Vigie"
Nouvelle-VM -Nom 'pfsense'         -OsType 'FreeBSD_64' -RamMo 1024 -Cpu 1 -DisqueGo 8  -Iso $IsoPfsense -Cartes nat, hostonly, intnet
Nouvelle-VM -Nom 'srv-supervision' -OsType 'Ubuntu_64'  -RamMo 2048 -Cpu 2 -DisqueGo 20 -Iso $IsoUbuntu  -Cartes hostonly
Nouvelle-VM -Nom 'srv-web'         -OsType 'Ubuntu_64'  -RamMo 1024 -Cpu 1 -DisqueGo 12 -Iso $IsoUbuntu  -Cartes intnet
if ($AvecServeurFichiers) {
    Nouvelle-VM -Nom 'srv-fichiers' -OsType 'Ubuntu_64' -RamMo 1024 -Cpu 1 -DisqueGo 12 -Iso $IsoUbuntu -Cartes intnet
}

Write-Host ""
Write-Host "Terminé. Ordre d'installation : pfsense, puis srv-supervision, puis srv-web."
Write-Host "Après chaque installation, éjecter l'ISO : VBoxManage storageattach <vm> --storagectl SATA --port 1 --device 0 --type dvddrive --medium emptydrive"
