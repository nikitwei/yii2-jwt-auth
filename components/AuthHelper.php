<?php

namespace app\modules\components;

use app\models\TrSessionApp;
use Yii;
use yii\web\BadRequestHttpException;

class AuthHelper
{

    /**
     * @throws BadRequestHttpException
     */
    public static function checkSignature($path)
    {
        date_default_timezone_set('Asia/Jakarta');

        $request = Yii::$app->request;
        $method = Yii::$app->request->method;

        $header = $request->headers;

        $body = Yii::$app->request->getRawBody();

        if (isset($header['x-signature'])) {
            $signatureArr = explode(':', $header['x-signature'], 2);
            if (!isset($signatureArr[1])) {
                throw new BadRequestHttpException('Invalid Signature Format');
            }
            $signature = $signatureArr[1];
            $time = $signatureArr[0];
            $secretKey = Yii::$app->params['appSecret'];

            $rawSignature = $time . ":" . $method . ":" . $path . ":";

            $hash = hash_hmac('sha256', $rawSignature, $secretKey);

            if ($signature !== $hash) {
                throw new BadRequestHttpException('Invalid Signature');
            }

            $signatureValid = Yii::$app->params['signatureValid'];
            $dateNow = date('Y-m-d H:i:s');
            $signatureDate = date('Y-m-d H:i:s', $time / 1000);
            $maxSignatureDate = date('Y-m-d H:i:s',
                strtotime("+$signatureValid seconds", strtotime($signatureDate)));

            if ($dateNow > $maxSignatureDate) {
                throw new BadRequestHttpException('Signature is Expired');
            }
        } else {
            throw new BadRequestHttpException('Signature is Empty');
        }
        return true;
    }

    public static function onlyPostMethod()
    {
        if (!Yii::$app->request->isPost) {
            throw new BadRequestHttpException('Only post method are allowed');
        }
    }

    public static function onlyGetMethod()
    {
        if (!Yii::$app->request->isGet) {
            throw new BadRequestHttpException('Only get method are allowed');
        }
    }

    public static function getIdentity()
    {
        $request = Yii::$app->request->headers;
        $bearer = explode('Bearer ', $request['authorization']);

        $identity = TrSessionApp::find()
            ->select(['email', 'userID', 'externalID', 'availableExternalID'])
            ->where(['accessToken' => $bearer])
            ->one();

        if ($identity) {

            return [
                'email' => $identity['email'],
                'userID' => $identity['userID'],
                'externalID' => $identity['externalID'],
                'availableExternalID' => $identity['availableExternalID']
            ];
        }

        return [
            'email' => "",
            'userID' => "",
            'externalID' => "",
            'availableExternalID' => ""
        ];
    }

    public static function updateSession($cardInformation, $userID, $externalID)
    {
        $request = Yii::$app->request->headers;
        $bearer = explode('Bearer ', $request['authorization']);

        $identity = TrSessionApp::find()
            ->where(['accessToken' => $bearer])
            ->one();

        $external_ids = [];
        foreach ($cardInformation as $card) {
            $external_ids[] = $card['external_id'];
        }

        if ($identity) {
            $identity->userID = $userID;
            $identity->externalID = $externalID;
            $identity->availableExternalID = json_encode($external_ids);
            $identity->save();
        }
    }

    public static function checkEnvironment()
    {
        $env = isset(Yii::$app->params['env']) ? strtoupper(Yii::$app->params['env']) : '';

        if ($env == '' || $env == 'PRODUCTION') {
            throw new BadRequestHttpException('This function is only for testing purposes');
        }

        return true;
    }

    public static function returnValue($statusCode, $message, $data = [], $line = [])
    {
        if (isset(Yii::$app->response->statusCode)) {
            Yii::$app->response->statusCode = $statusCode;
        }

        return [
            'status' => $statusCode,
            'message' => Yii::t('app', $message),
            'data' => $data,
            'line' => $line
        ];
    }

    public static function generateResponseToken($data = null)
    {
        $path = '/' . Yii::$app->controller->module->id . '/' . Yii::$app->controller->id . '/save-order';
        $method = null;
        if (Yii::$app->request->isGet) {
            $method = 'GET';
        }
        if (Yii::$app->request->isPost) {
            $method = 'POST';
        }
        if (Yii::$app->request->isPut) {
            $method = 'PUT';
        }

        $secretKey = Yii::$app->params['appSecret'];
        $rawSignature = $method . ":" . $path . ":";

        $rawSignature .= ($data) ? $data . ":" : null;

        $hash = hash_hmac('sha256', $rawSignature, $secretKey);

        return [
            "token" => $hash
        ];
    }
}