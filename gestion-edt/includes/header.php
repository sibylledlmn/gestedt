 <!DOCTYPE html>
 <html lang="fr">
 <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <link rel="stylesheet" href="../css/style.css">
     <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
     <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <title><?php echo $titrePage; ?></title>
     <link rel="manifest" href="/sae_edt_iut_info/gestion-edt/manifest.json">
     <script>
         if ('serviceWorker' in navigator) {
             navigator.serviceWorker.register('/sae_edt_iut_info/gestion-edt/sw.js');
         }
     </script>
 </head>
 <body>

     <header>
         <img src="../assets/images/logoIUTL1Blanc72dpi.png" alt="Logo IUT Lyon 1" class="logo">
         <h1>Gest'EDT</h1>
         <?php if (!isset($masquerBoutonDeconnexion)): ?>
             <a href="../connexion/deconnexion.php" class="bouton-deconnexion">
                Se déconnecter
            </a>
         <?php else: ?>
             <div style="width: 120px;"></div>
         <?php endif; ?>


 </header>
