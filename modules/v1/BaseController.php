<?php

namespace app\modules\v1;

use app\modules\components\AuthHelper;
use app\modules\components\CustomCors;
use Yii;
use yii\filters\AccessControl;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\VerbFilter;
use yii\helpers\Url;
use yii\rest\Controller;
use yii\web\Request;

/**
 * @property Request $request
 */
class BaseController extends Controller {
    public $req;

    public function __construct($id, $module, $config = []) {
        parent::__construct($id, $module, $config);
        $this->req = Yii::$app->request;
    }

    public function behaviors() {
        $behaviors = parent::behaviors();
        $auth = $behaviors['authenticator'];
        unset($behaviors['authenticator']);

        $behaviors['corsFilter'] = [
            'class' => CustomCors::class
        ];

        $behaviors['authenticator'] = $auth;
        $behaviors['authenticator'] = [
            'class' => CompositeAuth::class,
            'authMethods' => [
                HttpBearerAuth::class,
            ],
        ];

        $behaviors['verbs'] = [
            'class' => VerbFilter::class,
            'actions' => [
                '*' => ['POST', 'GET']
            ]
        ];

        return $behaviors;
    }

    public function beforeAction($action) {
        if (!parent::beforeAction($action)) {
            return true;
        }
        $actionID = $action->id == 'index' ? '' : $action->id;
        $requestUrl = str_replace(Yii::getAlias('@web'), '', Yii::$app->urlManager->createUrl(Yii::$app->requestedRoute));
        $path = '/' . $action->controller->module->id . '/' . $action->controller->id . '/' . $actionID;
        return AuthHelper::checkSignature($requestUrl);
    }
}
