<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailHelper {

    /**
     * Sends a Welcome Email to the parent when a student is registered.
     * 
     * @param array $student Student details array
     * @return bool True if successfully sent, false otherwise
     */
    public static function sendRegistrationEmail($student) {
        require_once __DIR__ . '/../../vendor/autoload.php';

        $recipientEmail = $student['parent_email'] ?? '';
        if (empty($recipientEmail) || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            error_log("Failed to send Welcome Email: Invalid or missing email address '$recipientEmail'.");
            return false;
        }

        $studentName = $student['full_name'] ?? '';
        $admissionNumber = $student['admission_number'] ?? '';
        $gradeName = $student['grade_name'] ?? 'N/A';
        $sectionName = $student['section_name'] ?? 'N/A';
        $academicYear = $student['academic_year'] ?? 'N/A';
        $registrationDate = $student['admission_date'] ?? '';

        $mail = new PHPMailer(true);

        try {
            // SMTP Settings
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USERNAME;
            $mail->Password   = SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = SMTP_PORT;

            // Sender and Recipient
            $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addAddress($recipientEmail, $student['parent_name'] ?? 'Parent');

            // Email Content
            $mail->isHTML(false);
            $mail->Subject = "Welcome to Embilipitiya Royal College";
            
            $mail->Body = "Dear Parent,\n\n"
                . "Welcome to Embilipitiya Royal College! We are pleased to inform you that your child has been successfully registered in our Student Attendance & Exam Marks Management System.\n\n"
                . "Student Details:\n"
                . "- Student Name: $studentName\n"
                . "- Admission Number: $admissionNumber\n"
                . "- Grade/Class: $gradeName - $sectionName\n"
                . "- Registration Date: $registrationDate\n\n"
                . "Thank you.\n\n"
                . "Regards,\n"
                . "Embilipitiya Royal College";

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Welcome Email sending failed for Student ID " . ($student['id'] ?? '') . ". Error: " . $mail->ErrorInfo ?: $e->getMessage());
            return false;
        }
    }
}
?>