
<?php
require_once '../vendor/autoload.php';
require_once __DIR__ . '/../includes/mail_local.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function configurerSMTP(PHPMailer $mail): void {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = MAIL_USERNAME;
    $mail->Password = MAIL_PASSWORD;
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer'       => false,
            'verify_peer_name'  => false,
            'allow_self_signed' => true,
        ]
    ];
    $mail->setFrom(MAIL_USERNAME, "Gest'EDT");
    $mail->addCC(MAIL_USERNAME);
}

function envoyerMail($destinataire, $nom, $token, $demandes) {

    $mail = new PHPMailer(true);

    try {
        configurerSMTP($mail);
        $mail->addAddress($destinataire);

        $mail->isHTML(true);
        $mail->Subject = "Confirmation de vos demandes - EDT";

        $lien = 'http://localhost/sae_edt_iut_info/gestion-edt/suivi/suivi_demandes.php?token=' . $token; // URL hardcodée pour localhost — à rendre dynamique en production

        // Construction des lignes de demandes
        $lignesDemandes = '';
        foreach ($demandes as $demande) {
            $type = htmlspecialchars($demande['type']);
            $cours = htmlspecialchars($demande['cours']);

            // Formatage date en français sans setlocale
            $partiesDate = explode('-', $demande['date']);
            $annee = (int)$partiesDate[0];
            $moisNum = (int)$partiesDate[1];
            $jour = (int)$partiesDate[2];
            $jours = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
            $mois = ['','janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
            $dateObj = mktime(12, 0, 0, $moisNum, $jour, $annee);
            $dateFormatee = $jours[date('w', $dateObj)] . ' ' . $jour . ' ' . $mois[$moisNum] . ' ' . $annee;

            $hDebut = substr($demande['heureDebut'], 0, 5);
            $hFin = substr($demande['heureFin'], 0, 5);

            $cssType = match(strtolower($demande['type'])) {
                'modification' => 'color:#3b82f6;',
                'ajout'        => 'color:#22c55e;',
                'suppression'  => 'color:#ef4444;',
                default        => 'color:#888;'
            };
            $couleurDot = match(strtolower($demande['type'])) {
                'modification' => '#3b82f6',
                'ajout'        => '#22c55e',
                'suppression'  => '#ef4444',
                default        => '#888'
            };

            $lignesDemandes .= "
                <div style='padding:12px 0; border-bottom:1px solid #e8e8e8;'>

                <div style='font-size:11px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; margin-bottom:4px; $cssType'>
                    <span style='display:inline-block; width:8px; height:8px; border-radius:50%; background-color:$couleurDot; margin-right:6px; vertical-align:middle;'></span>
                    $type
                </div>

                <div style='font-size:14px; font-weight:bold; color:#222; margin-bottom:2px;'>$cours</div>

                <div style='font-size:13px; color:#666; margin-bottom:4px;'>
                    $dateFormatee &nbsp;·&nbsp; $hDebut – $hFin
                </div>
            ";

            $lignesDemandes .= "</div>";
        }

        $mail->Body = "
        <!DOCTYPE html>
        <html lang='fr'>
        <head><meta charset='UTF-8'></head>
        <body style='margin:0; padding:0; background-color:#f4f4f4; font-family:Arial, sans-serif;'>

        <table width='600' cellpadding='0' cellspacing='0' align='center' style='max-width:600px; background:#ffffff; border-radius:6px; border:1px solid #ddd; margin:30px auto;'>
        <tr><td style='padding:0;'>

            <!-- HEADER -->
            <div style='background-color:#e8a020; padding:24px 20px; text-align:center;'>
                <h1 style='color:#ffffff; font-size:16px; margin:0; text-transform:uppercase; line-height:1.5;'>
                    Gest'EDT — IUT Lyon 1
                </h1>
            </div>

            <!-- CONTENU -->
            <div style='padding:30px 40px;'>
                <p style='font-size:14px; color:#333; margin-bottom:6px;'>Bonjour <strong>$nom</strong>,</p>
                <p style='font-size:14px; color:#333; margin-top:0; margin-bottom:20px;'>
                    Vos demandes de modification d'emploi du temps ont bien été enregistrées et transmises aux responsables de l'emploi du temps. Voici le récapitulatif de vos demandes :
                </p>

                <!-- RECAP -->
                <table width='100%' cellpadding='0' cellspacing='0' style='background-color:#f9f9f9; border:1px solid #e0e0e0; border-radius:4px; margin-bottom:24px;'>
                <tr><td style='padding:16px 20px;'>
                    <div style='font-size:11px; font-weight:bold; color:#888; text-transform:uppercase; letter-spacing:1px;'>
                        Récapitulatif des demandes
                    </div>
                </td></tr>
                <tr><td style='background-color:#ffffff; padding:0 20px;'>
                    $lignesDemandes
                </td></tr>
                </table>

                <!-- BOUTON -->
                <div style='text-align:center; margin:24px 0;'>
                    <a href='$lien' style='background-color:#e8a020; padding:14px 40px; border-radius:4px; text-decoration:none; display:inline-block;'>
                        <span style='color:#ffffff !important; font-size:14px; font-weight:bold;'>Suivre mes demandes</span>
                    </a>
                </div>

                <p style='text-align:center; font-size:12px; color:#888; margin-top:0;'>
                    Ce lien vous permettra de consulter l'état de vos demandes en temps réel.
                </p>
            </div>

            <!-- FOOTER -->
            <div style='background-color:#2d2d2d; padding:16px; text-align:center;'>
                <p style='color:#aaa; font-size:12px; margin:2px 0;'>IUT Lyon 1 – Département Informatique</p>
                <p style='color:#aaa; font-size:12px; margin:2px 0;'>Ne pas répondre à ce mail</p>
            </div>

        </td></tr>
        </table>

        </body>
        </html>
        ";

        $mail->AltBody = "Bonjour $nom,\n\nSuivez vos demandes ici : $lien";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("Erreur envoi mail : " . $mail->ErrorInfo);
        file_put_contents(__DIR__ . '/mail_debug.log', $mail->ErrorInfo . "\n", FILE_APPEND);
        return false;
    }
}


function envoyerMailCommentaire($destinataire, $nom, $token, $demande, $commentaire) {

    $mail = new PHPMailer(true);

    try {
        configurerSMTP($mail);
        $mail->addAddress($destinataire);

        $mail->isHTML(true);
        $mail->Subject = "Nouveau commentaire concernant votre demande";

        $lien = 'http://localhost/sae_edt_iut_info/gestion-edt/suivi/suivi_demandes.php?token=' . $token; // URL hardcodée pour localhost — à rendre dynamique en production

        $type = htmlspecialchars($demande['type_changement']);
        $cours = htmlspecialchars($demande['nom_cours']);
        // Formatage date en français sans setlocale
        $partiesDate = explode('-', $demande['date']);
        $annee = (int)$partiesDate[0];
        $moisNum = (int)$partiesDate[1];
        $jour = (int)$partiesDate[2];
        $jours = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
        $mois = ['','janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
        $dateObj = mktime(12, 0, 0, $moisNum, $jour, $annee);
        $dateFormatee = $jours[date('w', $dateObj)] . ' ' . $jour . ' ' . $mois[$moisNum] . ' ' . $annee;

        $hDebut = substr($demande['heure_debut'], 0, 5);
        $hFin   = substr($demande['heure_fin'], 0, 5);

        $commentaireHtml = nl2br(htmlspecialchars($commentaire));


        $mail->Body = "
        <!DOCTYPE html>
        <html lang='fr'>
        <head><meta charset='UTF-8'></head>
        <body style='margin:0; padding:0; background-color:#f4f4f4; font-family:Arial, sans-serif;'>

        <table width='600' cellpadding='0' cellspacing='0' align='center' style='max-width:600px; background:#ffffff; border-radius:6px; border:1px solid #ddd; margin:30px auto;'>
        <tr><td style='padding:0;'>

            <!-- HEADER -->
            <div style='background-color:#e8a020; padding:24px 20px; text-align:center;'>
                <h1 style='color:#ffffff; font-size:16px; margin:0; text-transform:uppercase; line-height:1.5;'>
                    Gest'EDT — IUT Lyon 1
                </h1>
            </div>

            <!-- CONTENU -->
            <div style='padding:30px 40px;'>
                 <p style='font-size:14px; color:#333; margin-bottom:6px;'>Bonjour <strong>$nom</strong>,</p>
          <p style='font-size:14px; color:#333; margin-top:0; margin-bottom:20px;'>
              Un responsable des emplois du temps a ajouté un commentaire à votre demande de
              <strong>$type</strong> concernant le cours <strong>$cours</strong>
              du <strong>$dateFormatee</strong> ($hDebut – $hFin).
          </p>

           <!-- COMMENTAIRE -->
          <div style='background:#f9f9f9; border-left:4px solid #e8a020; padding:16px 20px; margin:20px 0; border-radius:4px;'>
              <div style='font-size:11px; color:#888; text-transform:uppercase; letter-spacing:1px; margin-bottom:8px;'>Commentaire</div>
              <p style='font-size:14px; color:#333; margin:0;'>$commentaireHtml</p>
          </div>

                <!-- BOUTON -->
                <div style='text-align:center; margin:24px 0;'>
                    <a href='$lien' style='background-color:#e8a020; padding:14px 40px; border-radius:4px; text-decoration:none; display:inline-block;'>
                        <span style='color:#ffffff !important; font-size:14px; font-weight:bold;'>Suivre mes demandes</span>
                    </a>
                </div>

                <p style='text-align:center; font-size:12px; color:#888; margin-top:0;'>
                    Ce lien vous permet de consulter l'état de vos demandes en temps réel.
                </p>
            </div>

            <!-- FOOTER -->
            <div style='background-color:#2d2d2d; padding:16px; text-align:center;'>
                <p style='color:#aaa; font-size:12px; margin:2px 0;'>IUT Lyon 1 – Département Informatique</p>
                <p style='color:#aaa; font-size:12px; margin:2px 0;'>Ne pas répondre à ce mail</p>
            </div>

        </td></tr>
        </table>

        </body>
        </html>
        ";

        $mail->AltBody = "Bonjour $nom,\n\nUn commentaire a été ajouté à votre demande de $type pour le cours $cours du $dateFormatee.\n\nCommentaire : $commentaire\n\nSuivez vos demandes ici : $lien";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("Erreur envoi mail : " . $mail->ErrorInfo);
        file_put_contents(__DIR__ . '/mail_debug.log', $mail->ErrorInfo . "\n", FILE_APPEND);
        return false;
    }
}

function envoyerMailTicketTermine($destinataire, $nom, $token, $demandes) {

    $mail = new PHPMailer(true);

    try {
        configurerSMTP($mail);
        $mail->addAddress($destinataire);

        $mail->isHTML(true);
        $mail->Subject = "Vos demandes ont été traitées - EDT";

        $lien = 'http://localhost/sae_edt_iut_info/gestion-edt/suivi/suivi_demandes.php?token=' . $token; // URL hardcodée pour localhost — à rendre dynamique en production

        // Construction des lignes de demandes
        $lignesDemandes = '';
        foreach ($demandes as $demande) {
            $type = htmlspecialchars($demande['type_changement']);
            $cours = htmlspecialchars($demande['nom_cours']);

            // Formatage date en français sans setlocale
            $partiesDate = explode('-', $demande['date']);
            $annee = (int)$partiesDate[0];
            $moisNum = (int)$partiesDate[1];
            $jour = (int)$partiesDate[2];
            $jours = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
            $mois = ['','janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
            $dateObj = mktime(12, 0, 0, $moisNum, $jour, $annee);
            $dateFormatee = $jours[date('w', $dateObj)] . ' ' . $jour . ' ' . $mois[$moisNum] . ' ' . $annee;

            $hDebut = substr($demande['heure_debut'], 0, 5);
            $hFin = substr($demande['heure_fin'], 0, 5);

            $cssType = match(strtolower($demande['type_changement'])) {
                'modification' => 'color:#3b82f6;',
                'ajout'        => 'color:#22c55e;',
                'suppression'  => 'color:#ef4444;',
                default        => 'color:#888;'
            };
            $couleurDot = match(strtolower($demande['type_changement'])) {
                'modification' => '#3b82f6',
                'ajout'        => '#22c55e',
                'suppression'  => '#ef4444',
                default        => '#888'
            };

            $lignesDemandes .= "
                <div style='padding:12px 0; border-bottom:1px solid #e8e8e8;'>

                <div style='font-size:11px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; margin-bottom:4px; $cssType'>
                    <span style='display:inline-block; width:8px; height:8px; border-radius:50%; background-color:$couleurDot; margin-right:6px; vertical-align:middle;'></span>
                    $type
                </div>

                <div style='font-size:14px; font-weight:bold; color:#222; margin-bottom:2px;'>$cours</div>

                <div style='font-size:13px; color:#666; margin-bottom:4px;'>
                    $dateFormatee &nbsp;·&nbsp; $hDebut – $hFin
                </div>
            ";

            $lignesDemandes .= "</div>";
        }

        $mail->Body = "
        <!DOCTYPE html>
        <html lang='fr'>
        <head><meta charset='UTF-8'></head>
        <body style='margin:0; padding:0; background-color:#f4f4f4; font-family:Arial, sans-serif;'>

        <table width='600' cellpadding='0' cellspacing='0' align='center' style='max-width:600px; background:#ffffff; border-radius:6px; border:1px solid #ddd; margin:30px auto;'>
        <tr><td style='padding:0;'>

            <!-- HEADER -->
            <div style='background-color:#e8a020; padding:24px 20px; text-align:center;'>
                <h1 style='color:#ffffff; font-size:16px; margin:0; text-transform:uppercase; line-height:1.5;'>
                    Gest'EDT — IUT Lyon 1
                </h1>
            </div>

            <!-- CONTENU -->
            <div style='padding:30px 40px;'>
                <p style='font-size:14px; color:#333; margin-bottom:6px;'>Bonjour <strong>$nom</strong>,</p>
                <p style='font-size:14px; color:#333; margin-top:0; margin-bottom:20px;'>
                    Toutes vos demandes de modification d'emploi du temps ont été traitées par l'administration. Vous pouvez consulter leur état dans l'interface de suivi. Voici le récapitulatif de vos demandes :
                </p>

                <!-- RECAP -->
                <table width='100%' cellpadding='0' cellspacing='0' style='background-color:#f9f9f9; border:1px solid #e0e0e0; border-radius:4px; margin-bottom:24px;'>
                <tr><td style='padding:16px 20px;'>
                    <div style='font-size:11px; font-weight:bold; color:#888; text-transform:uppercase; letter-spacing:1px;'>
                        Récapitulatif des demandes
                    </div>
                </td></tr>
                <tr><td style='background-color:#ffffff; padding:0 20px;'>
                    $lignesDemandes
                </td></tr>
                </table>

                <!-- BOUTON -->
                <div style='text-align:center; margin:24px 0;'>
                    <a href='$lien' style='background-color:#e8a020; padding:14px 40px; border-radius:4px; text-decoration:none; display:inline-block;'>
                        <span style='color:#ffffff !important; font-size:14px; font-weight:bold;'>Suivre mes demandes</span>
                    </a>
                </div>

                <p style='text-align:center; font-size:12px; color:#888; margin-top:0;'>
                    Ce lien vous permettra de consulter l'état de vos demandes en temps réel.
                </p>
            </div>

            <!-- FOOTER -->
            <div style='background-color:#2d2d2d; padding:16px; text-align:center;'>
                <p style='color:#aaa; font-size:12px; margin:2px 0;'>IUT Lyon 1 – Département Informatique</p>
                <p style='color:#aaa; font-size:12px; margin:2px 0;'>Ne pas répondre à ce mail</p>
            </div>

        </td></tr>
        </table>

        </body>
        </html>
        ";

        $mail->AltBody = "Bonjour $nom,\n\nSuivez vos demandes ici : $lien";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("Erreur envoi mail : " . $mail->ErrorInfo);
        file_put_contents(__DIR__ . '/mail_debug.log', $mail->ErrorInfo . "\n", FILE_APPEND);
        return false;
    }
}
