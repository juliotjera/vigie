# Configure Zabbix pour Vigie par l'API JSON-RPC, depuis le PC hôte :
#   - groupe d'hôtes « Serveurs Linux » ; srv-web déclaré, « Zabbix server » renommé srv-supervision
#   - rôle « Vigie (lecture API) » limité à host.get, item.get, history.get
#   - groupe d'utilisateurs « Vigie » (lecture seule, pas d'accès à l'interface web) et compte vigie-api
#   - jeton d'API valable un an, écrit directement dans le .env de Vigie (jamais affiché)
# Le script peut être relancé : il réutilise ce qui existe et remplace seulement le jeton.
# Usage : .\configurer-zabbix.ps1 [-Url http://192.168.10.20/zabbix] [-Utilisateur Admin] [-FichierEnv ..\..\.env]
param(
    [string] $Url = 'http://192.168.10.20/zabbix',
    [string] $Utilisateur = 'Admin',
    [string] $FichierEnv = (Join-Path $PSScriptRoot '..\..\.env')
)
$ErrorActionPreference = 'Stop'

$api = "$Url/api_jsonrpc.php"
$script:session = $null
$script:numero = 0

function Appeler([string] $methode, $params, [string] $jeton = $script:session) {
    $script:numero++
    $corps = @{ jsonrpc = '2.0'; method = $methode; params = $params; id = $script:numero } | ConvertTo-Json -Depth 10
    $entetes = @{}
    if ($jeton) { $entetes['Authorization'] = "Bearer $jeton" }
    $reponse = Invoke-RestMethod -Uri $api -Method Post -ContentType 'application/json-rpc' -Headers $entetes `
        -Body ([Text.Encoding]::UTF8.GetBytes($corps))
    if ($reponse.error) { throw "$methode : $($reponse.error.message) $($reponse.error.data)" }
    return $reponse.result
}

function Premier($liste) { if ($liste) { return @($liste)[0] } }

# --- Connexion (le mot de passe est saisi par l'administrateur, jamais stocké) ---
$version = Appeler 'apiinfo.version' @() $null
Write-Host "Zabbix $version sur $Url"
$secret = Read-Host "Mot de passe de $Utilisateur" -AsSecureString
$bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secret)
try {
    $motDePasse = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr)
    $script:session = Appeler 'user.login' @{ username = $Utilisateur; password = $motDePasse } $null
} finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
    $motDePasse = $null
}

try {
    # --- Groupe d'hôtes ---
    $groupe = Premier (Appeler 'hostgroup.get' @{ output = @('groupid'); filter = @{ name = @('Serveurs Linux') } })
    $groupeId = if ($groupe) { $groupe.groupid } else { (Appeler 'hostgroup.create' @{ name = 'Serveurs Linux' }).groupids[0] }
    Write-Host "Groupe d'hôtes « Serveurs Linux » : $groupeId"

    $modele = Premier (Appeler 'template.get' @{ output = @('templateid'); filter = @{ host = @('Linux by Zabbix agent') } })
    if (-not $modele) { throw 'Modèle « Linux by Zabbix agent » introuvable.' }

    # --- srv-supervision : l'hôte « Zabbix server » créé à l'installation (agent local 127.0.0.1) ---
    $superv = Premier (Appeler 'host.get' @{ output = @('hostid'); filter = @{ host = @('srv-supervision') } })
    if (-not $superv) {
        $superv = Premier (Appeler 'host.get' @{ output = @('hostid'); filter = @{ host = @('Zabbix server') } })
        if (-not $superv) { throw 'Ni « srv-supervision » ni « Zabbix server » dans Zabbix.' }
        Appeler 'host.update' @{ hostid = $superv.hostid; host = 'srv-supervision'; name = 'srv-supervision' } | Out-Null
        Write-Host 'Hôte « Zabbix server » renommé srv-supervision'
    }
    Appeler 'hostgroup.massadd' @{ groups = @(@{ groupid = $groupeId }); hosts = @(@{ hostid = $superv.hostid }) } | Out-Null

    # --- srv-web : agent sur le réseau SERVEURS ---
    $web = Premier (Appeler 'host.get' @{ output = @('hostid'); filter = @{ host = @('srv-web') } })
    if (-not $web) {
        Appeler 'host.create' @{
            host       = 'srv-web'
            groups     = @(@{ groupid = $groupeId })
            templates  = @(@{ templateid = $modele.templateid })
            interfaces = @(@{ type = 1; main = 1; useip = 1; ip = '192.168.20.10'; dns = ''; port = '10050' })
        } | Out-Null
        Write-Host 'Hôte srv-web créé (agent 192.168.20.10:10050, modèle Linux by Zabbix agent)'
    } else {
        Write-Host 'Hôte srv-web déjà déclaré'
    }

    # --- Rôle : API en lecture, limitée aux trois méthodes utilisées par Vigie ---
    $role = Premier (Appeler 'role.get' @{ output = @('roleid'); filter = @{ name = @('Vigie (lecture API)') } })
    $roleId = if ($role) { $role.roleid } else {
        (Appeler 'role.create' @{
            name  = 'Vigie (lecture API)'
            type  = 1
            rules = @{
                'ui.default_access'      = 0
                'ui'                     = @(@{ name = 'monitoring.dashboard'; status = 1 })
                'modules.default_access' = 0
                'actions.default_access' = 0
                'api.access'             = 1
                'api.mode'               = 1
                'api'                    = @('host.get', 'item.get', 'history.get')
            }
        }).roleids[0]
    }
    Write-Host "Rôle « Vigie (lecture API) » : $roleId"

    # --- Groupe d'utilisateurs : lecture seule sur Serveurs Linux, interface web désactivée ---
    $usrgrp = Premier (Appeler 'usergroup.get' @{ output = @('usrgrpid'); filter = @{ name = @('Vigie') } })
    $usrgrpId = if ($usrgrp) { $usrgrp.usrgrpid } else {
        (Appeler 'usergroup.create' @{
            name              = 'Vigie'
            gui_access        = 3
            hostgroup_rights  = @(@{ id = $groupeId; permission = 2 })
        }).usrgrpids[0]
    }
    Write-Host "Groupe d'utilisateurs « Vigie » : $usrgrpId"

    # --- Compte vigie-api : mot de passe aléatoire jamais utilisé (pas d'accès web), seul le jeton sert ---
    $compte = Premier (Appeler 'user.get' @{ output = @('userid'); filter = @{ username = @('vigie-api') } })
    $compteId = if ($compte) { $compte.userid } else {
        $alphabet = [char[]]'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'
        $octets = New-Object byte[] 32
        [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($octets)
        $aleatoire = -join ($octets | ForEach-Object { $alphabet[$_ % $alphabet.Length] })
        (Appeler 'user.create' @{
            username = 'vigie-api'
            passwd   = $aleatoire
            roleid   = $roleId
            usrgrps  = @(@{ usrgrpid = $usrgrpId })
        }).userids[0]
    }
    Write-Host "Compte vigie-api : $compteId"

    # --- Jeton : on remplace l'ancien, car Zabbix ne réaffiche jamais un jeton ---
    $anciens = @(Appeler 'token.get' @{ output = @('tokenid'); userids = @($compteId); filter = @{ name = @('vigie') } })
    if ($anciens.Count -gt 0) { Appeler 'token.delete' @($anciens | ForEach-Object { $_.tokenid }) | Out-Null }
    $expiration = [DateTimeOffset]::UtcNow.AddYears(1).ToUnixTimeSeconds()
    $tokenId = (Appeler 'token.create' @{ name = 'vigie'; userid = $compteId; expires_at = $expiration }).tokenids[0]
    $jeton = (Premier (Appeler 'token.generate' @($tokenId))).token

    # --- Contrôle : le jeton voit les hôtes et n'a pas le droit de modifier ---
    $hotes = Appeler 'host.get' @{ output = @('host') } $jeton
    Write-Host ("Le jeton voit : " + (($hotes | ForEach-Object { $_.host }) -join ', '))
    try {
        Appeler 'host.update' @{ hostid = $superv.hostid; description = 'test' } $jeton | Out-Null
        Write-Warning 'Le jeton a pu modifier un hôte : vérifier le rôle !'
    } catch {
        Write-Host 'Écriture refusée au jeton : moindre privilège vérifié'
    }

    # --- .env de Vigie : source zabbix, URL et jeton ---
    $chemin = (Resolve-Path $FichierEnv).Path
    $contenu = [IO.File]::ReadAllText($chemin)
    foreach ($paire in @(@('VIGIE_SOURCE', 'zabbix'), @('ZABBIX_URL', $Url), @('ZABBIX_TOKEN', $jeton))) {
        $motif = "(?m)^$($paire[0])=.*$"
        $ligne = "$($paire[0])=$($paire[1])"
        if ($contenu -match $motif) { $contenu = [regex]::Replace($contenu, $motif, $ligne.Replace('$', '$$')) }
        else { $contenu = $contenu.TrimEnd() + "`n$ligne`n" }
    }
    [IO.File]::WriteAllText($chemin, $contenu, (New-Object Text.UTF8Encoding($false)))
    $jeton = $null
    Write-Host "Jeton (expire dans un an) écrit dans $chemin"
    Write-Host 'Suite : php artisan config:clear ; php artisan vigie:synchroniser ; php artisan vigie:cycle'
} finally {
    try { Appeler 'user.logout' @() | Out-Null } catch { }
}
