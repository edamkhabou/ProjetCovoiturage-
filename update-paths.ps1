# Script de mise à jour automatique des chemins
# Après réorganisation des fichiers dans /pages

Write-Host "🔄 Mise à jour des chemins dans tous les fichiers PHP..." -ForegroundColor Cyan

$rootPath = "c:\xampp\htdocs\test\ProjetCovoiturage"

# Fonction pour mettre à jour les chemins dans un fichier
function Update-Paths {
    param (
        [string]$filePath,
        [string]$relativeDepth
    )
    
    Write-Host "📝 Traitement: $filePath" -ForegroundColor Yellow
    
    $content = Get-Content $filePath -Raw -Encoding UTF8
    $originalContent = $content
    
    # Mise à jour des require_once et include pour auth.php
    $content = $content -replace "require_once\s+'auth\.php'", "require_once '$relativeDepth/auth.php'"
    $content = $content -replace 'require_once\s+"auth\.php"', "require_once '$relativeDepth/auth.php'"
    $content = $content -replace "require_once\s+__DIR__\s*\.\s*'/auth\.php'", "require_once __DIR__ . '$relativeDepth/auth.php'"
    
    # Mise à jour des chemins vers config/database.php
    $content = $content -replace "require_once\s+'config/database\.php'", "require_once '$relativeDepth/config/database.php'"
    $content = $content -replace 'require_once\s+"config/database\.php"', "require_once '$relativeDepth/config/database.php'"
    $content = $content -replace "require_once\s+__DIR__\s*\.\s*'/config/database\.php'", "require_once __DIR__ . '$relativeDepth/config/database.php'"
    
    # Mise à jour des chemins vers config/config.php
    $content = $content -replace "require_once\s+'config/config\.php'", "require_once '$relativeDepth/config/config.php'"
    $content = $content -replace 'require_once\s+"config/config\.php"', "require_once '$relativeDepth/config/config.php'"
    
    # Mise à jour des redirections header Location
    $content = $content -replace "header\(`'Location: accueil\.php", "header('Location: $relativeDepth/accueil.php"
    $content = $content -replace "header\(`'Location: login\.php", "header('Location: ../auth/login.php"
    $content = $content -replace "header\(`'Location: register\.html", "header('Location: ../auth/register.html"
    $content = $content -replace "header\(`'Location: mes-trajets\.php", "header('Location: ../trajets/mes-trajets.php"
    $content = $content -replace "header\(`'Location: mes-reservations\.php", "header('Location: ../reservations/mes-reservations.php"
    $content = $content -replace "header\(`'Location: messages\.php", "header('Location: ../messages/messages.php"
    $content = $content -replace "header\(`'Location: admin\.php", "header('Location: ../admin/admin.php"
    
    # Mise à jour des href dans les liens HTML
    $content = $content -replace 'href="accueil\.php"', 'href="' + $relativeDepth + '/accueil.php"'
    $content = $content -replace 'href="login\.php"', 'href="../auth/login.php"'
    $content = $content -replace 'href="register\.html"', 'href="../auth/register.html"'
    $content = $content -replace 'href="logout\.php"', 'href="../auth/logout.php"'
    $content = $content -replace 'href="proposer-trajet\.php"', 'href="../trajets/proposer-trajet.php"'
    $content = $content -replace 'href="mes-trajets\.php"', 'href="../trajets/mes-trajets.php"'
    $content = $content -replace 'href="mes-reservations\.php"', 'href="../reservations/mes-reservations.php"'
    $content = $content -replace 'href="messages\.php"', 'href="../messages/messages.php"'
    $content = $content -replace 'href="admin\.php"', 'href="../admin/admin.php"'
    $content = $content -replace 'href="trajet-details\.php', 'href="../trajets/trajet-details.php'
    $content = $content -replace 'href="voir-avis\.php', 'href="../avis/voir-avis.php'
    $content = $content -replace 'href="laisser-avis\.php', 'href="../avis/laisser-avis.php"'
    $content = $content -replace 'href="conversation\.php', 'href="../messages/conversation.php'
    
    # Mise à jour des actions de formulaires
    $content = $content -replace 'action="login\.php"', 'action="login.php"'
    $content = $content -replace 'action="register\.php"', 'action="register.php"'
    
    if ($content -ne $originalContent) {
        Set-Content -Path $filePath -Value $content -Encoding UTF8 -NoNewline
        Write-Host "  ✅ Fichier mis à jour" -ForegroundColor Green
    } else {
        Write-Host "  ℹ️  Aucune modification nécessaire" -ForegroundColor Gray
    }
}

# Traiter les fichiers dans pages/auth (profondeur: ../../)
Write-Host "`n📁 Traitement des fichiers AUTH..." -ForegroundColor Magenta
Get-ChildItem "$rootPath\pages\auth\*.php" | ForEach-Object {
    Update-Paths -filePath $_.FullName -relativeDepth "../.."
}

# Traiter les fichiers dans pages/trajets (profondeur: ../../)
Write-Host "`n📁 Traitement des fichiers TRAJETS..." -ForegroundColor Magenta
Get-ChildItem "$rootPath\pages\trajets\*.php" | ForEach-Object {
    Update-Paths -filePath $_.FullName -relativeDepth "../.."
}

# Traiter les fichiers dans pages/reservations (profondeur: ../../)
Write-Host "`n📁 Traitement des fichiers RESERVATIONS..." -ForegroundColor Magenta
Get-ChildItem "$rootPath\pages\reservations\*.php" | ForEach-Object {
    Update-Paths -filePath $_.FullName -relativeDepth "../.."
}

# Traiter les fichiers dans pages/messages (profondeur: ../../)
Write-Host "`n📁 Traitement des fichiers MESSAGES..." -ForegroundColor Magenta
Get-ChildItem "$rootPath\pages\messages\*.php" | ForEach-Object {
    Update-Paths -filePath $_.FullName -relativeDepth "../.."
}

# Traiter les fichiers dans pages/avis (profondeur: ../../)
Write-Host "`n📁 Traitement des fichiers AVIS..." -ForegroundColor Magenta
Get-ChildItem "$rootPath\pages\avis\*.php" | ForEach-Object {
    Update-Paths -filePath $_.FullName -relativeDepth "../.."
}

# Traiter les fichiers dans pages/admin (profondeur: ../../)
Write-Host "`n📁 Traitement des fichiers ADMIN..." -ForegroundColor Magenta
Get-ChildItem "$rootPath\pages\admin\*.php" | ForEach-Object {
    Update-Paths -filePath $_.FullName -relativeDepth "../.."
}

Write-Host "`n✨ Mise à jour terminée !" -ForegroundColor Green
Write-Host "📊 Vérifiez les fichiers pour vous assurer que tout fonctionne correctement." -ForegroundColor Cyan
