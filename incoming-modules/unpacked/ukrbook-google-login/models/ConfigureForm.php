<?php
namespace portallcomua\ukrbookGoogleLogin\models;
use Yii;
use yii\base\Model;
use yii\helpers\Url;
class ConfigureForm extends Model
{
    public $enabled = false;
    public $clientId = '';
    public $clientSecret = '';
    public $existingClientSecret = '';
    public $redirectUri = '';
    public function rules()
    {
        return [
            [['enabled'], 'boolean'],
            [['clientId'], 'required', 'when' => fn() => (bool)$this->enabled],
            [['clientSecret'], 'required', 'when' => fn() => (bool)$this->enabled && $this->existingClientSecret === ''],
            [['clientId', 'clientSecret', 'existingClientSecret'], 'string', 'max' => 2048],
        ];
    }
    public function attributeLabels()
    {
        return [
            'enabled' => 'Увімкнути вхід через Google',
            'clientId' => 'Google Client ID',
            'clientSecret' => 'Google Client Secret',
            'redirectUri' => 'Authorized redirect URI',
        ];
    }
    public function loadSettings()
    {
        $module = Yii::$app->getModule('ukrbook-google-login');
        $this->enabled = (bool)$module->settings->get('enabled', false);
        $this->clientId = (string)$module->settings->get('clientId', '');
        $this->existingClientSecret = (string)$module->settings->get('clientSecret', '');
        $this->clientSecret = '';
        $this->redirectUri = Url::to(['/user/auth/external', 'authclient' => 'ukrbook-google'], true);
    }
    public function saveSettings()
    {
        $module = Yii::$app->getModule('ukrbook-google-login');
        $secret = $this->clientSecret !== '' ? $this->clientSecret : $this->existingClientSecret;
        $module->settings->set('enabled', (bool)$this->enabled);
        $module->settings->set('clientId', trim((string)$this->clientId));
        $module->settings->set('clientSecret', $secret);
        $this->existingClientSecret = $secret;
        return true;
    }
    public function getUsableClientSecret()
    {
        return $this->clientSecret !== '' ? $this->clientSecret : $this->existingClientSecret;
    }
    public static function getInstance()
    {
        $model = new static();
        $model->loadSettings();
        return $model;
    }
}
