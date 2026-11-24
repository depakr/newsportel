<?php

$thePage = 'contact';

include 'inc/headerSec.php';

require_once __DIR__ . '/system/halchal_security.php';

require_once __DIR__ . '/inc/halchal-contact-data.php';



$hcContact = halchal_contact_build_data(is_array($getPage) ? $getPage : array(), $obj);

$useRecaptchaV3 = Halchal_Security::isRecaptchaEnabledFor($obj, 'contact');



$isAdvertiseInquiry = (isset($_GET['for']) && $_GET['for'] === 'advertise')

    || (isset($_POST['for']) && $_POST['for'] === 'advertise');

$contactReturnUrl = 'contact-us.php' . ($isAdvertiseInquiry ? '?for=advertise' : '');



$form = array(

    'fullname' => '',

    'email' => '',

    'address' => '',

    'message' => '',

);

$formErrors = array();



if (isset($_POST['btn_submit'])) {

    if (isset($_POST['for']) && $_POST['for'] === 'advertise') {

        $isAdvertiseInquiry = true;

        $contactReturnUrl = 'contact-us.php?for=advertise';

    }



    $form['fullname'] = isset($_POST['fullname']) ? trim(strip_tags($_POST['fullname'])) : '';

    $form['email'] = isset($_POST['email']) ? trim(strip_tags($_POST['email'])) : '';

    $form['address'] = isset($_POST['address']) ? trim(strip_tags($_POST['address'])) : '';

    $form['message'] = isset($_POST['message']) ? trim(strip_tags($_POST['message'])) : '';



    if ($form['fullname'] === '' || mb_strlen($form['fullname']) < 2) {

        $formErrors['fullname'] = 'कृपया नाम लेख्नुहोस् (कम्तीमा २ अक्षर)।';

    } elseif (mb_strlen($form['fullname']) > 120) {

        $formErrors['fullname'] = 'नाम धेरै लामो छ।';

    }



    if ($form['email'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {

        $formErrors['email'] = 'मान्य इमेल ठेगाना लेख्नुहोस्।';

    }



    if ($form['address'] !== '' && mb_strlen($form['address']) > 200) {

        $formErrors['address'] = 'ठेगाना धेरै लामो छ।';

    }



    if ($form['message'] === '' || mb_strlen($form['message']) < 10) {

        $formErrors['message'] = 'सन्देश कम्तीमा १० अक्षरको हुनुपर्छ।';

    } elseif (mb_strlen($form['message']) > 5000) {

        $formErrors['message'] = 'सन्देश धेरै लामो छ (अधिकतम ५००० अक्षर)।';

    }



    $captchaOk = true;

    if ($useRecaptchaV3) {

        $rc = Halchal_Security::verifyRecaptchaV3(

            $obj,

            isset($_POST['g-recaptcha-response']) ? $_POST['g-recaptcha-response'] : '',

            'contact'

        );

        $captchaOk = $rc['ok'];

        if (!$captchaOk) {

            $formErrors['_form'] = $rc['message'];

        }

    }



    if ($isAdvertiseInquiry && !empty($hcContact['ad_emails'])) {

        $toEmail = $hcContact['ad_emails'][0];

    } else {

        $toEmail = $hcContact['primary_email'];

        if ($toEmail === '' && !empty($hcContact['ad_emails'])) {

            $toEmail = $hcContact['ad_emails'][0];

        }

    }

    if ($toEmail === '') {

        $formErrors['_form'] = 'सम्पर्क इमेल सेट गरिएको छैन। Admin → About Company मा इमेल थप्नुहोस्।';

    }



    if (empty($formErrors) && $captchaOk) {

        require_once __DIR__ . '/classes/mailer/PHPMailerAutoload.php';

        $mail = new PHPMailer;

        $mail->setFrom($form['email'], $form['fullname']);

        $mail->addAddress($toEmail);

        $mail->addReplyTo($form['email'], $form['fullname']);

        $mail->isHTML(true);

        $mail->CharSet = 'UTF-8';

        $mail->Subject = ($isAdvertiseInquiry ? 'विज्ञापन सम्बन्धी सन्देश — ' : 'सम्पर्क सन्देश — ')

            . (defined('SITE_URL') ? SITE_URL : 'Halchal');

        $body = '<p><strong>प्रकार:</strong> ' . ($isAdvertiseInquiry ? 'विज्ञापन' : 'सामान्य सम्पर्क') . '</p>';

        $body .= '<p><strong>नाम:</strong> ' . htmlspecialchars($form['fullname'], ENT_QUOTES, 'UTF-8') . '</p>';

        $body .= '<p><strong>इमेल:</strong> ' . htmlspecialchars($form['email'], ENT_QUOTES, 'UTF-8') . '</p>';

        if ($form['address'] !== '') {

            $body .= '<p><strong>ठेगाना:</strong> ' . htmlspecialchars($form['address'], ENT_QUOTES, 'UTF-8') . '</p>';

        }

        $body .= '<p><strong>सन्देश:</strong></p><p>' . nl2br(htmlspecialchars($form['message'], ENT_QUOTES, 'UTF-8')) . '</p>';

        $mail->Body = $body;

        $mail->AltBody = $form['message'];



        if ($mail->send()) {

            $thanks = $isAdvertiseInquiry

                ? 'धन्यवाद! तपाईंको विज्ञापन सम्बन्धी सन्देश प्राप्त भयो। चाँडै सम्पर्क गर्नेछौं।'

                : 'धन्यवाद! तपाईंको सन्देश प्राप्त भयो। चाँडै सम्पर्क गर्नेछौं।';

            Page_finder::set_message($thanks, 'success');

            $obj->redirect($contactReturnUrl);

            exit;

        }

        $formErrors['_form'] = 'सन्देश पठाउन सकिएन। कृपया पछि फेरि प्रयास गर्नुहोस्।';

    }

}



$formTitle = $isAdvertiseInquiry ? 'विज्ञापनको लागी सन्देश पठाउनुहोस्' : 'सन्देश पठाउनुहोस्';

$messagePlaceholder = $isAdvertiseInquiry

    ? 'विज्ञापनको प्रकार, अवधि, र आफ्नो सम्पर्क विवरण लेख्नुहोस्...'

    : '';

?>

    <body>

		<?php include 'inc/header.php';?>

		<main id="main-content" class="site-section halchal-contact-page<?php echo $isAdvertiseInquiry ? ' halchal-contact-page--advertise' : ''; ?>">

			<div class="container">

				<div class="bg-white padding margin-top margin-bottom no-padding-top">

					<?php

					$flash = Page_finder::get_message();

					if ($flash) {

						echo $flash;

					}

					if (!empty($formErrors['_form']) && !$flash) {

						echo '<div class="alert alert-danger"><strong>' . htmlspecialchars($formErrors['_form'], ENT_QUOTES, 'UTF-8') . '</strong></div>';

					}

					if ($isAdvertiseInquiry && !$flash && empty($formErrors)) {

						echo '<div class="alert alert-info halchal-contact-ad-intro">विज्ञापन राख्न चाहनुहुन्छ? तलको फारम भर्नुहोस् — हामी चाँडै सम्पर्क गर्नेछौं।</div>';

					}

					?>

					<div class="row halchal-contact-layout">

						<div class="col-lg-5">

							<div class="halchal-section-head margin-top">

								<h2 class="halchal-section-title"><?php echo $isAdvertiseInquiry ? 'विज्ञापन सम्पर्क' : 'सम्पर्क विवरण'; ?></h2>

							</div>

							<?php include __DIR__ . '/inc/halchal-contact-info-panel.php'; ?>

						</div>

						<div class="col-lg-7">

							<article class="module module-detail margin-top" id="halchal-contact-form">

								<div class="halchal-section-head">

									<h2 class="halchal-section-title"><?php echo htmlspecialchars($formTitle, ENT_QUOTES, 'UTF-8'); ?></h2>

								</div>

								<section>

									<div class="halchal-contact-form-wrap">

										<form method="post" class="halchal-contact-form" novalidate>

											<?php if ($isAdvertiseInquiry): ?>

											<input type="hidden" name="for" value="advertise">

											<?php endif; ?>

											<div class="mb-3">

												<label for="InputCName" class="form-label">नाम <span class="text-danger">*</span></label>

												<input type="text" name="fullname" class="form-control<?php echo isset($formErrors['fullname']) ? ' is-invalid' : ''; ?>" id="InputCName" required maxlength="120" value="<?php echo htmlspecialchars($form['fullname'], ENT_QUOTES, 'UTF-8'); ?>">

												<?php if (isset($formErrors['fullname'])): ?>

												<div class="invalid-feedback"><?php echo htmlspecialchars($formErrors['fullname'], ENT_QUOTES, 'UTF-8'); ?></div>

												<?php endif; ?>

											</div>

											<div class="mb-3">

												<label for="InputCEmail" class="form-label">ईमेल <span class="text-danger">*</span></label>

												<input type="email" name="email" class="form-control<?php echo isset($formErrors['email']) ? ' is-invalid' : ''; ?>" id="InputCEmail" required maxlength="200" value="<?php echo htmlspecialchars($form['email'], ENT_QUOTES, 'UTF-8'); ?>">

												<?php if (isset($formErrors['email'])): ?>

												<div class="invalid-feedback"><?php echo htmlspecialchars($formErrors['email'], ENT_QUOTES, 'UTF-8'); ?></div>

												<?php endif; ?>

											</div>

											<div class="mb-3">

												<label for="InputCAddress" class="form-label">ठेगाना</label>

												<input type="text" name="address" class="form-control<?php echo isset($formErrors['address']) ? ' is-invalid' : ''; ?>" id="InputCAddress" maxlength="200" value="<?php echo htmlspecialchars($form['address'], ENT_QUOTES, 'UTF-8'); ?>">

												<?php if (isset($formErrors['address'])): ?>

												<div class="invalid-feedback"><?php echo htmlspecialchars($formErrors['address'], ENT_QUOTES, 'UTF-8'); ?></div>

												<?php endif; ?>

											</div>

											<div class="mb-3">

												<label for="InputCMessage" class="form-label">सन्देश <span class="text-danger">*</span></label>

												<textarea name="message" class="form-control<?php echo isset($formErrors['message']) ? ' is-invalid' : ''; ?>" id="InputCMessage" rows="8" required maxlength="5000" placeholder="<?php echo htmlspecialchars($messagePlaceholder, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($form['message'], ENT_QUOTES, 'UTF-8'); ?></textarea>

												<?php if (isset($formErrors['message'])): ?>

												<div class="invalid-feedback"><?php echo htmlspecialchars($formErrors['message'], ENT_QUOTES, 'UTF-8'); ?></div>

												<?php endif; ?>

											</div>

											<?php if ($useRecaptchaV3): ?>

											<p class="halchal-contact-recaptcha-note">Protected by Google reCAPTCHA v3.</p>

											<?php endif; ?>

											<button type="submit" name="btn_submit" class="btn halchal-contact-submit">पठाउनुहोस्</button>

										</form>

									</div>

								</section>

							</article>

						</div>

					</div>

				</div>

			</div>

		</main>

		<?php include 'inc/footer.php'; ?>

	</body>

</html>

