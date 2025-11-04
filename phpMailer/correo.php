<?php
                use PHPMailer\PHPMailer\PHPMailer;
                use PHPMailer\PHPMailer\SMTP; 
                use PHPMailer\PHPMailer\Exception;

                require $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/Exception.php';
                require $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/PHPMailer.php';
                require $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/SMTP.php';

                function enviarCorreo($titulo,$mensaje,$correo,$nombre){
                 //    return 1;

                //contenido necesario 

                //Create an instance; passing `true` enables exceptions
                $mail = new PHPMailer(true);

                try {
                    //Server settings IMPORTANTE EL   $mail->SMTPDebug = 2; DESPLIEGA LA VISUALIZACION DE ERRORES
                    //Y ESO ES LO QUE DETIENE LA EJECUCION DEL CODIGO PHP, POR ENDE PARA OMITIR LA VISUALIZACION SE LE INDICA 0
                    $mail->SMTPDebug = 0;                      //Enable verbose debug output, es para que se vean los errore  ponerle 0 indica inactivo y 2 activo
                    $mail->isSMTP();                                            //Send using SMTP
                    $mail->Host       = 'smtp.gmail.com';                     //Set the SMTP server to send through
                    $mail->SMTPAuth   = true;                                   //Enable SMTP authentication
                    $mail->Username   = 'AQUI EL CORREO';                     //SMTP username
                    $mail->Password   = 'AQUI LA CONTRA';                               //SMTP password
                    //$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;            //Enable implicit TLS encryption
                    $mail->SMTPSecure = "tls";            //Enable implicit TLS encryption, sino tiene habilitado ssl se coloca tls
                    $mail->Port       = 587;                                    //TCP port to connect to; use 587 if you have set `SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS`

                    //Recipients
                    $mail->setFrom('drakeriver12210@gmail.com', 'Support Fubolito');
                    $mail->addAddress($correo, $nombre);     //Add a recipient//AQUI VA QUIEN LO RECIBE
                   // $mail->addAddress($correo, 'Usuario');     //Add a recipient//AQUI VA QUIEN LO RECIBE
                  
                    
                   
                    //Content
                    //$tokens=10;
                    $mail->isHTML(true);                                  //Set email format to HTML
                    $mail->Subject = $titulo;
                    $mail->Body    = $mensaje;

 
                   // $mail->send();
                    //probablemente ya no sea necesario el if pero igual lo dejo por que si
                    if ($mail->send()) {
                        // Envío exitoso
                        return 1;
                    }
                  
                    //echo 'Message has been sent';
                } catch (Exception $e) {
                    //echo "Error: {$mail->ErrorInfo}";
                }
                return 0;
            }