
<?php
$success = isset($_GET['success']);
$emailFailed = isset($_GET['email_failed']);
$error = isset($_GET['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Contact Us | Spark Digits</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 35px 15px;
    font-family: Arial, sans-serif;
    background: #f7f2ed;
    color: #30252a;
}

.container {
    max-width: 650px;
    margin: 30px auto;
    background: white;
    padding: 40px;
    border-radius: 18px;
    box-shadow: 0 12px 40px #0000000d;
}

.logo {
    text-align: center;
    color: #852638;
    font-size: 27px;
    font-weight: bold;
    margin-bottom: 10px;
}

h1 {
    text-align: center;
    font-size: 27px;
}

.subtitle {
    text-align: center;
    color: #888;
    margin-bottom: 30px;
}

label {
    display: block;
    margin: 18px 0 8px;
    font-weight: bold;
    font-size: 14px;
}

input, select, textarea {
    width: 100%;
    padding: 14px;
    border: 1px solid #e4dadd;
    border-radius: 9px;
    font-size: 15px;
    font-family: Arial, sans-serif;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #852638;
    box-shadow: 0 0 0 3px #85263815;
}

textarea {
    min-height: 130px;
    resize: vertical;
}

button {
    width: 100%;
    margin-top: 25px;
    padding: 15px;
    background: #852638;
    color: white;
    border: 0;
    border-radius: 9px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: .3s;
}

button:hover {
    background: #67202f;
    transform: translateY(-2px);
}

.alert {
    padding: 14px;
    margin: 18px 0;
    border-radius: 8px;
    font-size: 14px;
    line-height: 1.6;
}

.success {
    background: #e8f7ec;
    color: #216b36;
}

.warning {
    background: #fff3dc;
    color: #875600;
}

.error {
    background: #ffeded;
    color: #a32020;
}

@media(max-width:500px) {
    .container { padding: 25px 20px; }
}
</style>
</head>

<body>

<div class="container">

    <div class="logo">SPARK DIGITS</div>

    <h1>Get In Touch</h1>

    <p class="subtitle">
        Tell us about your project. We'd love to hear from you.
    </p>

    <?php if ($success && !$emailFailed): ?>
        <div class="alert success">
            Your enquiry has been submitted successfully!
        </div>
    <?php elseif ($success && $emailFailed): ?>
        <div class="alert warning">
            Your enquiry was saved successfully, but the email notification could not be sent. Please contact the administrator.
        </div>
    <?php elseif ($error): ?>
        <div class="alert error">
            Something went wrong. Please check your details and try again.
        </div>
    <?php endif; ?>

    <form action="send-enquiry.php" method="POST">

        <label>Your Name *</label>
        <input
            type="text"
            name="name"
            maxlength="100"
            placeholder="Enter your full name"
            required
        >

        <label>Email Address *</label>
        <input
            type="email"
            name="email"
            maxlength="150"
            placeholder="Enter your email"
            required
        >

        <label>Phone Number *</label>
        <input
            type="tel"
            name="phone"
            maxlength="20"
            placeholder="Enter your phone number"
            required
        >

        <label>Select Service *</label>
        <select name="service" required>
            <option value="">Choose a service</option>
            <option value="Website Development">Website Development</option>
            <option value="E-Commerce Website">E-Commerce Website</option>
            <option value="Digital Marketing">Digital Marketing</option>
            <option value="SEO Services">SEO Services</option>
            <option value="Graphic Design">Graphic Design</option>
            <option value="Other">Other</option>
        </select>

        <label>Your Message *</label>
        <textarea
            name="message"
            placeholder="Tell us about your project..."
            required
        ></textarea>

        <!-- Spam protection -->
        <div style="position:absolute;left:-9999px;" aria-hidden="true">
            <label>Leave this field empty</label>
            <input type="text" name="website" tabindex="-1" autocomplete="off">
        </div>

        <button type="submit">
            Submit Enquiry →
        </button>

    </form>

</div>

</body>
</html>
