<?php

namespace app\modules\v1;

use Yii;
use yii\filters\auth\HttpBearerAuth;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\filters\VerbFilter;
use app\models\MsUser;
use app\models\TrLoginActivity;

class UserController extends Controller
{
    public function behaviors()
    {
        return [
            'authenticator' => [
                'class' => \yii\filters\auth\HttpBearerAuth::class,
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['GET'],
                    'view' => ['GET'],
                    'create' => ['POST'],
                    'update' => ['PUT', 'PATCH'],
                    'delete' => ['DELETE'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        // Response format is already set in Module::init()
        $this->enableCsrfValidation = false;

        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        return MsUser::getAllUsers();
    }

    public function actionView($id)
    {
        return MsUser::getUserById($id);
    }

    public function actionCreate()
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

        return MsUser::createUser($userData);
    }

    public function actionUpdate($id)
    {
        $user = MsUser::findOne($id);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'User not found'
            ];
        }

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

        return $user->updateUser($userData);
    }

    public function actionDelete($id)
    {
        $user = MsUser::findOne($id);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'User not found'
            ];
        }

        return $user->deleteUser();
    }
}