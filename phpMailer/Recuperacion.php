<?php 
	@session_start();
	use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\SMTP; 
    use PHPMailer\PHPMailer\Exception;


    require __DIR__.'/Exception.php';
    require __DIR__.'/PHPMailer.php';
    require __DIR__.'/SMTP.php';
    


	/**
	 * Esta clase permitirá el envío de passwords
	 */
	class Recuperacion
	{
	    /**
	     * summary
	     */
	    public function __construct($argumentos)
	    {
	        
	    }


	    public static function enviar_correo_reset($email_usuario,$password){
	    	include "../assets/config/conexion.php";

	    	$datos_persona = Recuperacion::obtener_datos_persona($email_usuario);

	    	$mail = new PHPMailer(true);
			try {
				//Server settings
			    $mail->SMTPDebug = 0;                      //Enable verbose debug output
			    // $mail->SMTPDebug = SMTP::DEBUG_SERVER;                      //Enable verbose debug output
			    $mail->isSMTP();                                            //Send using SMTP
			    $mail->Host       = 'smtp.gmail.com';                     //Set the SMTP server to send through
			    $mail->SMTPAuth   = true;                                   //Enable SMTP authentication
			    $mail->Username   = 'jmlopezjarz16@gmail.com';                     //SMTP username
			    $mail->Password   = 'xigy reyh uwod qbwi';                               //SMTP password
				$mail->SMTPSecure = "tls";            //Enable implicit TLS encryption, sino tiene habilitado ssl se coloca tls
				$mail->Port       = 587;      
			    //Recipients
			    $mail->setFrom('jmlopezjarz16@gmail.com', 'Cambios de contraseña');
			    $es=0;
			    $correo=$datos_persona["email"];
			    
				$mail->addAddress($datos_persona["email"],$datos_persona["nombre"]);     //Add a recipient
					 
			    $mail->CharSet = "UTF-8";
			     

			    //Content
			    $mail->isHTML(true);                                  //Set email format to HTML
			    $mail->Subject = 'Recuperación de contraseña';

			    $contrasena=$password;
			    $enlace="http://localhost/login.php";//aca cambiar por el enlace a produccion
			    $array_correos=array();
			    $mail->Body    = Recuperacion::plantilla_recuperacion($datos_persona["nombre"],$contrasena,$enlace);
			    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';

			    $mail->send();
			    // return 'Mensaje enviado al correo: '.$correo;

			    array_push($array_correos, array("correo"=>"exito"));
			} catch (Exception $e) {
				array_push($array_correos, array("correo"=>"error"));
			    // return "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
			}

			return $array_correos;
	    }


	    public static function obtener_datos_persona($email){
	    	include "../assets/config/conexion.php";
	    	$sql = "SELECT * FROM usuario u WHERE email = ?";
		    $stmt = $conexion->prepare($sql); // Preparar la consulta en MySQLi
		    $stmt->bind_param('s', $email); // Vincular el parámetro de email (tipo string)
		    $stmt->execute();
		    $result = $stmt->get_result(); // Obtener el resultado de la consulta
		    $user = $result->fetch_assoc(); // Obtener el resultado como un array asociativo

		    return $user;
	    }


	    public static function plantilla_recuperacion($nombre,$contrasena,$enlace){
	    	return '<!DOCTYPE html>
				<html lang="es">
				<head>
				    <meta charset="UTF-8">
				    <meta name="viewport" content="width=device-width, initial-scale=1.0">
				    <title>Recuperación de Contraseña</title>
				    <style>
				        body {
				            font-family: Arial, sans-serif;
				            margin: 0;
				            padding: 0;
				            background-color: #f4f4f4;
				            color: #333;
				        }
				        .email-container {
				            width: 100%;
				            max-width: 600px;
				            margin: 0 auto;
				            background-color: #ffffff;
				            padding: 20px;
				            border-radius: 8px;
				            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
				        }
				        h2 {
				            color: #4CAF50;
				            font-size: 24px;
				            text-align: center;
				        }
				        p {
				            font-size: 16px;
				            line-height: 1.6;
				        }
				        .code {
				            display: inline-block;
				            padding: 10px 20px;
				            background-color: #4CAF50;
				            color: white;
				            font-size: 20px;
				            font-weight: bold;
				            border-radius: 5px;
				            margin: 10px 0;
				        }
				        .footer {
				            font-size: 14px;
				            color: #777;
				            text-align: center;
				            margin-top: 20px;
				        }
				        .footer a {
				            color: #4CAF50;
				            text-decoration: none;
				        }
				    </style>
				</head>
				<body>

				<div class="email-container">
				    <h2>Recuperación de Contraseña</h2>
				    <p>Hola, '.$nombre.'</p>
				    <p>Hemos recibido una solicitud para recuperar tu contraseña en nuestro sistema. A continuación, te proporcionamos una contraseña temporal que puedes utilizar para restablecer tu contraseña:</p>
				    
				    <p class="code">'.$contrasena.'</p>
				    
				    <p>Si no solicitaste la recuperación de la contraseña, por favor ignora este correo.</p>
				    
				    <p>Gracias por utilizar nuestro servicio.</p>

				    <div class="footer">
				        <p>Este correo electrónico fue enviado automáticamente. No respondas a este correo.</p>
				        <p>Para ingresar al sistema visita el siguiente enlace <a href="'.$enlace.'">Ingreso al sistema</a>.</p>
				    </div>
				</div>

				</body>
				</html>';
	    }
	}

?>