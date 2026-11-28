# Fonctions communes aux scripts qui configurent Zabbix par son API JSON-RPC (à charger avec « . »).

$script:session = $null
$script:numero = 0

function Appeler([string] $methode, $params, [string] $jeton = $script:session) {
    $script:numero++
    $corps = @{ jsonrpc = '2.0'; method = $methode; params = $params; id = $script:numero } | ConvertTo-Json -Depth 10
    $entetes = @{}
    if ($jeton) { $entetes['Authorization'] = "Bearer $jeton" }
    $reponse = Invoke-RestMethod -Uri $script:api -Method Post -ContentType 'application/json-rpc' -Headers $entetes `
        -Body ([Text.Encoding]::UTF8.GetBytes($corps))
    if ($reponse.error) { throw "$methode : $($reponse.error.message) $($reponse.error.data)" }
    return $reponse.result
}

function Premier($liste) { if ($liste) { return @($liste)[0] } }

# Saisie masquée d'un secret ; la valeur en clair ne vit que le temps de l'appel à l'API
function Lire-Secret([string] $invite, [int] $longueurMin = 1) {
    while ($true) {
        $secure = Read-Host $invite -AsSecureString
        $bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
        try { $clair = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr) }
        finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr) }
        if ($clair.Length -ge $longueurMin) { return $clair }
        Write-Warning "Au moins $longueurMin caractères."
    }
}

function Connecter-Zabbix([string] $url, [string] $utilisateur) {
    $script:api = "$url/api_jsonrpc.php"
    $version = Appeler 'apiinfo.version' @() $null
    Write-Host "Zabbix $version sur $url"
    $motDePasse = Lire-Secret "Mot de passe de $utilisateur"
    $script:session = Appeler 'user.login' @{ username = $utilisateur; password = $motDePasse } $null
}

function Deconnecter-Zabbix {
    try { Appeler 'user.logout' @() | Out-Null } catch { }
}

# Groupe d'hôtes : réutilisé s'il existe, créé sinon
function Groupe-Hotes([string] $nom) {
    $groupe = Premier (Appeler 'hostgroup.get' @{ output = @('groupid'); filter = @{ name = @($nom) } })
    if ($groupe) { return $groupe.groupid }
    return (Appeler 'hostgroup.create' @{ name = $nom }).groupids[0]
}
