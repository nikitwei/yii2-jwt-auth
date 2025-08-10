<?php

namespace app\modules\v1;

use app\models\MsLogin;
use app\models\MsUser;
use Yii;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\VerbFilter;
use yii\web\Controller;

/**
 *
 */
class AuthController extends Controller
{
    public function behaviors()
    {
        return [
            'authenticator' => [
                'class' => \yii\filters\auth\HttpBearerAuth::class,
                'except' => ['sign-up', 'sign-in'],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'sign-up' => ['POST'],
                    'sign-in' => ['POST'],
                    'sign-out' => ['POST'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        // Response format is already set in Module::init()

        // Disable CSRF validation for API
        $this->enableCsrfValidation = false;

        return parent::beforeAction($action);
    }

    public function actionSignUp()
    {
        $request = Yii::$app->request;

        // Get JSON input or form data
        $data = $request->getBodyParams();
        if (empty($data)) {
            $data = json_decode($request->getRawBody(), true) ?: [];
        }

        $userData = [
            'firstname' => $data['firstname'] ?? $request->post('firstname'),
            'lastname' => $data['lastname'] ?? $request->post('lastname'),
            'email' => $data['email'] ?? $request->post('email'),
        ];

        $loginData = [
            'username' => $data['username'] ?? $request->post('username'),
            'password' => $data['password'] ?? $request->post('password'),
        ];

        return MsUser::createUserWithLogin($userData, $loginData);
    }

    public function actionSignIn()
    {
        $request = Yii::$app->request;

        // Get JSON input or form data
        $data = $request->getBodyParams();
        if (empty($data)) {
            $data = json_decode($request->getRawBody(), true) ?: [];
        }

        $username = $data['username'] ?? $request->post('username');
        $password = $data['password'] ?? $request->post('password');

        return MsLogin::authenticateUser(
            $username,
            $password,
            $request->getUserIP(),
            $request->getUserAgent()
        );
    }

    public function actionSignOut()
    {
        $request = Yii::$app->request;
        $authHeader = $request->getHeaders()->get('Authorization');

        if (!$authHeader || !preg_match('/^Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return [
                'success' => false,
                'message' => 'Authorization header required'
            ];
        }

        $accessToken = $matches[1];
        return MsLogin::logoutUser($accessToken);
    }
}