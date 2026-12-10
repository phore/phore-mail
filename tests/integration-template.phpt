<?php
/**
 * Created by PhpStorm.
 * User: matthes
 * Date: 25.07.18
 * Time: 11:25
 */

namespace Test;
use Phore\Mail\PhoreMailer;
use Tester\Assert;
use Tester\Environment;
require __DIR__ . "/../vendor/autoload.php";

Environment::setup();


$template = <<<EOT
{mail to=recipient_email name=recipient_name}
{mail from="sender@example.org" name="My organisation"}
{subject}This is a cute subject for {=name}{/subject}

{html}
    <body>
        <h1>Hello {= name}</h1>
        <p>This is a Html Mail</p>
    </body>
{/html}

Hello {=name},

This is the alternative text E-Mail part.
EOT;



$mailer = new PhoreMailer();
$mailer->config([
    "Host" => "smtp.example.org",
    "SMTPAuth" => true,
    "Port" => 2525
]);

$mail = $mailer->prepare($template, [
    "name" => "John Doe",
    "recipient_email" => "recipient@example.org",
    "recipient_name" => "Some Name"
]);

Assert::same("smtp", $mail->Mailer);
Assert::same("smtp.example.org", $mail->Host);
Assert::same(2525, $mail->Port);
Assert::true($mail->SMTPAuth);
Assert::same("sender@example.org", $mail->From);
Assert::same(["recipient@example.org"], array_keys($mail->getAllRecipientAddresses()));
Assert::same("This is a cute subject for John Doe", $mail->Subject);
Assert::contains("<h1>Hello John Doe</h1>", $mail->Body);
Assert::contains("Hello John Doe,", $mail->AltBody);
Assert::true($mail->preSend());
$mime = $mail->getSentMIMEMessage();
Assert::contains("multipart/alternative", $mime);
Assert::contains("text/plain", $mime);
Assert::contains("text/html", $mime);

$mail = $mailer->prepare(
    "{mail to='other@example.org' from='sender@example.org' subject='hello'}Hello guys"
);

Assert::same(["other@example.org"], array_keys($mail->getAllRecipientAddresses()));
Assert::same("hello", $mail->Subject);
Assert::same("", $mail->AltBody);
Assert::contains("Hello guys", $mail->Body);
Assert::true($mail->preSend());
$mime = $mail->getSentMIMEMessage();
Assert::contains("text/plain", $mime);
Assert::notContains("multipart/alternative", $mime);
