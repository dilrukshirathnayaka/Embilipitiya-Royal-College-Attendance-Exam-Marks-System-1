<?php

class SmsHelper
{

    /**
     * Send SMS notification to Parent
     *
     * @param string $recipientName
     * @param string $recipientPhone
     * @param string $message
     * @return bool
     */

    public static function send($recipientName, $recipientPhone, $message)
    {

        $timestamp = date('Y-m-d H:i:s');


        // Validate phone number
        if(empty($recipientPhone)){
            return false;
        }


        // Convert Sri Lankan number format
        if(substr($recipientPhone,0,1) == "0"){

            $recipientPhone = "94" . substr($recipientPhone,1);

        }



        /*
        SMS API Configuration

        Replace these values
        with your SMS provider details
        */


        $username = "YOUR_SMS_USERNAME";

        $password = "YOUR_SMS_PASSWORD";

        $senderId = "ROYALCOLLEGE";



        $data = [

            "username" => $username,

            "password" => $password,

            "from" => $senderId,

            "to" => $recipientPhone,

            "message" => $message

        ];



        $ch = curl_init();



        curl_setopt($ch, CURLOPT_URL,
            "YOUR_SMS_API_URL"
        );


        curl_setopt($ch, CURLOPT_POST,true);


        curl_setopt($ch, CURLOPT_POSTFIELDS,
            http_build_query($data)
        );


        curl_setopt($ch, CURLOPT_RETURNTRANSFER,true);



        $response = curl_exec($ch);



        curl_close($ch);



        /*
        Save SMS Log
        */


        $log = "

[$timestamp]

SMS SENT

Parent:
$recipientName

Phone:
$recipientPhone

Message:
$message

Response:
$response


";



        file_put_contents(

            __DIR__ . '/../../sms.log',

            $log,

            FILE_APPEND

        );



        // Database Activity Log

        logActivity(

            'SMS Sent',

            "To: $recipientName ($recipientPhone)"

        );



        return true;


    }

}

?>