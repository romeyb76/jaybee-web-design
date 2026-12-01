<?php
	ini_set('display_errors', 1);
	error_reporting(E_ALL);

	use PHPMailer\PHPMailer\PHPMailer;
	use PHPMailer\PHPMailer\Exception;

	// Load PHPMailer
	require 'PHPMailer/src/Exception.php';
	require 'PHPMailer/src/PHPMailer.php';
	require 'PHPMailer/src/SMTP.php';

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$name    = $_POST['name'] ?? '';
		$email   = $_POST['email'] ?? '';
		$website = $_POST['website'] ?? '';
		$issue   = $_POST['issue'] ?? '';
		$message = $_POST['message'] ?? '';
		$subject = "New Contact Form Submission from $name";

		// Verify reCAPTCHA

		$recaptchaSecret = "6Ld5NooqAAAAAE95sZReEkiV-uqhNBMjYUHPV93S";
		$recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';

		$verify = file_get_contents(
			"https://www.google.com/recaptcha/api/siteverify?secret={$recaptchaSecret}&response={$recaptchaResponse}"
		);

		$captchaSuccess = json_decode($verify);

		if (!$captchaSuccess->success) {
			echo "<h3>reCAPTCHA verification failed. Please try again.</h3>";
			exit();
		}

		// Create PHPMailer instance
		$mail = new PHPMailer(true);

		try {
			// SMTP configuration for Namecheap cPanel email
			$mail->isSMTP();
			$mail->Host       = 'mail.jaybeewebdesign.com';
			$mail->SMTPAuth   = true;
			$mail->Username   = 'SMTP_USER';
			$mail->Password   = 'SMTP_PASS';
			$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL encryption
			$mail->Port       = 465;

			$mail->setFrom('jaybee@jaybeewebdesign.com', 'JayBee Web Design');
			$mail->addAddress('jaybee@jaybeewebdesign.com');

			$mail->Subject = $subject;
			$mail->Body    = "You have a new inquiry from $name.\n\nEmail: $email\n\nWebsite: $website\n\nIssue: $issue\n\n\n$message";

			$mail->send();

			// Send auto-reply
			$reply = new PHPMailer(true);
			$reply->isSMTP();
			$reply->Host       = 'mail.jaybeewebdesign.com';
			$reply->SMTPAuth   = true;
			$reply->Username   = 'jaybee@jaybeewebdesign.com';
			$reply->Password   = 'Peaflower2015!';
			$reply->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
			$reply->Port       = 465;

			$reply->setFrom('jaybee@jaybeewebdesign.com', 'JayBee Web Design');
			$reply->addAddress($email);
			$reply->Subject = 'Thanks for contacting JayBee Web Design!';
			$reply->Body    = "Hi $name,\n\nThanks for reaching out! I’ve received your message and will get back to you shortly.\n\nBest,\nJerome\nJayBee Web Design";

			$reply->send();

			header("Location: contact.html?MessageSent");
			exit();

		} catch (Exception $e) {
			// If PHPMailer fails, fall back to PHP mail()
			$to      = "jaybee@jaybeewebdesign.com";
			$headers = "From: JayBee Web Design <jaybee@jaybeewebdesign.com>\r\n" .
					"Reply-To: $email\r\n" .
					"Content-Type: text/plain; charset=UTF-8\r\n";

			$body = "You have a new inquiry from $name.\n\nEmail: $email\n\nWebsite: $website\n\nIssue: $issue\n\nMessage:\n$message";

			if (mail($to, $subject, $body, $headers)) {
				// If PHP mail() worked, still show success
				header("Location: contact.html?MessageSent");
				exit();
			} else {
				echo "<h3>Sorry, your message could not be sent.</h3>";
				echo "<p>PHPMailer error: {$mail->ErrorInfo}</p>";
			}
		}
	}
?>