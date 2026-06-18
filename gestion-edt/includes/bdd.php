<?php                                                                                                                                                                                                                            
                                                                                                                                                                                                                                   
  // Si config locale existe → on l'utilise                                                                                                                                                                                        
  if (file_exists(__DIR__ . '/bdd_local.php')) {
      require __DIR__ . '/bdd_local.php';                                                                                                                                                                                          
  } else {
      // Sinon → config XAMPP par défaut                                                                                                                                                                                           
      $pdo = new PDO(
          "mysql:host=localhost;port=3306;dbname=sae_edt", "root", ""
      );                                                                                                                                                                                                                           
      $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  }     