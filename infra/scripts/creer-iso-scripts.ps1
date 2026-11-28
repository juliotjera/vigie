# Usage : .\creer-iso-scripts.ps1 -Source <dossier> -Iso <fichier.iso>
param([string] $Source = (Join-Path $PSScriptRoot '.'), [string] $Iso = 'D:\ISO\vigie-scripts.iso', [string] $Nom = 'VIGIE')
# Crée une image ISO (ISO 9660 + Joliet) à partir d'un dossier, avec l'API IMAPI2 intégrée à Windows.
Add-Type -TypeDefinition @'
using System; using System.IO; using System.Runtime.InteropServices; using System.Runtime.InteropServices.ComTypes;
public static class EcritureIso {
    public static void Ecrire(object flux, string chemin) {
        IStream s = (IStream)flux; byte[] tampon = new byte[65536]; IntPtr lus = Marshal.AllocHGlobal(4);
        using (FileStream f = File.Create(chemin)) {
            while (true) { s.Read(tampon, tampon.Length, lus); int n = Marshal.ReadInt32(lus); if (n == 0) break; f.Write(tampon, 0, n); }
        }
        Marshal.FreeHGlobal(lus);
    }
}
'@
$image = New-Object -ComObject IMAPI2FS.MsftFileSystemImage
$image.FileSystemsToCreate = 3
$image.VolumeName = $Nom
$image.Root.AddTree($Source, $false)
[EcritureIso]::Ecrire($image.CreateResultImage().ImageStream, $Iso)
Get-Item $Iso | Select-Object Name, Length
