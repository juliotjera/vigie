# Déclare pfSense dans Zabbix (SNMPv3 authPriv) et prépare ce que Vigie lit sur le pare-feu :
#   - groupe « Réseau », hôte pfsense (192.168.10.1:161, modèle « PFSense by SNMP »)
#   - droit de lecture du groupe d'utilisateurs « Vigie » sur « Réseau »
#   - item calculé vigie.wan.utilisation = débit max (entrant/sortant) de em0 ÷ débit de l'abonnement
# Prérequis : paquet NET-SNMP installé sur pfSense avec l'utilisateur SNMPv3 zabbix (02-pfsense.md),
# et configurer-zabbix.ps1 déjà lancé. Les phrases secrètes SNMP sont saisies au clavier, jamais stockées.
# Usage : .\ajouter-pfsense.ps1 [-DebitWanMbits 20] [-MettreAJourSnmp] [-Url http://192.168.10.20/zabbix] [-Utilisateur Admin]
param(
    [int] $DebitWanMbits = 20,
    [string] $Url = 'http://192.168.10.20/zabbix',
    [string] $Utilisateur = 'Admin',
    [string] $AdressePfsense = '192.168.10.1',
    [string] $InterfaceWan = 'em0',
    [switch] $MettreAJourSnmp
)
$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'zabbix-api.ps1')

Connecter-Zabbix $Url $Utilisateur

try {
    $groupeId = Groupe-Hotes 'Réseau'
    Write-Host "Groupe d'hôtes « Réseau » : $groupeId"

    $modele = Premier (Appeler 'template.get' @{ output = @('templateid'); filter = @{ host = @('PFSense by SNMP') } })
    if (-not $modele) { throw 'Modèle « PFSense by SNMP » introuvable.' }

    # --- Interface SNMPv3 : SHA et AES, comme l'utilisateur créé dans NET-SNMP ---
    function Details-Snmp {
        Write-Host "Phrases secrètes de l'utilisateur SNMPv3 « zabbix » saisies dans pfSense (8 caractères minimum) :"
        return @{
            version        = 3
            bulk           = 1
            securityname   = 'zabbix'
            contextname    = ''
            securitylevel  = 2   # authPriv
            authprotocol   = 1   # SHA1
            authpassphrase = (Lire-Secret '  Authentification (SHA)' 8)
            privprotocol   = 1   # AES128
            privpassphrase = (Lire-Secret '  Chiffrement (AES)' 8)
        }
    }

    $hote = Premier (Appeler 'host.get' @{ output = @('hostid'); selectInterfaces = @('interfaceid', 'type'); filter = @{ host = @('pfsense') } })
    if ($hote) {
        $hoteId = $hote.hostid
        if ($MettreAJourSnmp) {
            $interface = @($hote.interfaces | Where-Object { $_.type -eq '2' })[0]
            Appeler 'hostinterface.update' @{ interfaceid = $interface.interfaceid; details = (Details-Snmp) } | Out-Null
            Write-Host 'Hôte pfsense déjà déclaré : paramètres SNMPv3 mis à jour'
        } else {
            Write-Host 'Hôte pfsense déjà déclaré (phrases secrètes inchangées ; -MettreAJourSnmp pour les modifier)'
        }
    } else {
        $details = Details-Snmp
        $hoteId = (Appeler 'host.create' @{
            host       = 'pfsense'
            groups     = @(@{ groupid = $groupeId })
            templates  = @(@{ templateid = $modele.templateid })
            interfaces = @(@{ type = 2; main = 1; useip = 1; ip = $AdressePfsense; dns = ''; port = '161'; details = $details })
        }).hostids[0]
        Write-Host "Hôte pfsense créé (SNMPv3 authPriv sur ${AdressePfsense}:161, modèle PFSense by SNMP)"
        $details = $null
    }

    # --- Vigie doit pouvoir lire le groupe Réseau ---
    $usrgrp = Premier (Appeler 'usergroup.get' @{ output = @('usrgrpid'); selectHostGroupRights = 'extend'; filter = @{ name = @('Vigie') } })
    if (-not $usrgrp) { throw "Groupe d'utilisateurs « Vigie » introuvable : lancer d'abord configurer-zabbix.ps1." }
    $droits = @($usrgrp.hostgroup_rights | ForEach-Object { @{ id = $_.id; permission = [int] $_.permission } })
    if (-not ($droits | Where-Object { $_.id -eq $groupeId })) {
        $droits += @{ id = $groupeId; permission = 2 }
        Appeler 'usergroup.update' @{ usrgrpid = $usrgrp.usrgrpid; hostgroup_rights = $droits } | Out-Null
    }
    Write-Host "Le groupe « Vigie » lit maintenant « Réseau »"

    # --- Découverte des interfaces : on la déclenche tout de suite au lieu d'attendre son intervalle ---
    $regles = @(Appeler 'discoveryrule.get' @{ output = @('itemid'); hostids = @($hoteId) })
    if ($regles.Count -gt 0) {
        Appeler 'task.create' @($regles | ForEach-Object { @{ type = 6; request = @{ itemid = $_.itemid } } }) | Out-Null
    }

    Write-Host "Attente des items de l'interface $InterfaceWan (SNMP joignable ? jusqu'à 3 minutes)..."
    $entrant = $null; $sortant = $null
    for ($essai = 0; $essai -lt 18 -and -not ($entrant -and $sortant); $essai++) {
        Start-Sleep -Seconds 10
        $items = @(Appeler 'item.get' @{ output = @('key_', 'name'); hostids = @($hoteId); search = @{ name = $InterfaceWan } })
        # Débit en bit/s calculé par le modèle : net.if.in[<index SNMP>] et net.if.out[<index SNMP>]
        $entrant = Premier ($items | Where-Object { $_.key_ -match '^net\.if\.in\[\d+\]$' })
        $sortant = Premier ($items | Where-Object { $_.key_ -match '^net\.if\.out\[\d+\]$' })
    }
    if (-not ($entrant -and $sortant)) {
        $etat = Premier (Appeler 'host.get' @{ output = @('hostid'); hostids = @($hoteId); selectInterfaces = @('available', 'error') })
        Write-Warning "Items de $InterfaceWan pas encore découverts. État SNMP : $($etat.interfaces[0].error)"
        Write-Warning 'Vérifier NET-SNMP et les phrases secrètes, puis relancer ce script.'
        return
    }

    # --- Item calculé lu par Vigie : utilisation du lien WAN en % ---
    $debitBits = $DebitWanMbits * 1000000
    $formule = "100*max(last(//$($entrant.key_)),last(//$($sortant.key_)))/$debitBits"
    $wan = Premier (Appeler 'item.get' @{ output = @('itemid'); hostids = @($hoteId); filter = @{ key_ = @('vigie.wan.utilisation') } })
    if ($wan) {
        Appeler 'item.update' @{ itemid = $wan.itemid; params = $formule } | Out-Null
    } else {
        Appeler 'item.create' @{
            hostid     = $hoteId
            name       = 'Utilisation du lien WAN'
            key_       = 'vigie.wan.utilisation'
            type       = 15      # calculé
            value_type = 0       # flottant
            units      = '%'
            delay      = '1m'
            params     = $formule
        } | Out-Null
    }
    Write-Host "Item vigie.wan.utilisation : $formule"
    Write-Host 'Suite : php artisan vigie:synchroniser ; php artisan vigie:cycle'
} finally {
    Deconnecter-Zabbix
}
