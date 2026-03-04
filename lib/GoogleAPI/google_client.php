<?php
class GoogleClient {
    private $clientId;
    private $clientSecret;
    private $redirectUri;
    
    public function __construct() {
        $this->clientId = '680924803313-k52el6hrser3p9vjfp84dsehrcb1nlii.apps.googleusercontent.com';
        $this->clientSecret = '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';
        $this->redirectUri = 'http://localhost/auth/google-callback.php';
    }
    
    public function getAuthUrl() {
        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_state'] = $state;
        
        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'offline',
            'state' => $state,
            'prompt' => 'consent'
        ];
        
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }
    
    public function authenticate($code, $state) {
        if (!isset($_SESSION['oauth_state']) || $state !== $_SESSION['oauth_state']) {
            return false;
        }
        
        unset($_SESSION['oauth_state']);
        
        $tokenData = $this->getAccessToken($code);
        
        if (!$tokenData || !isset($tokenData['access_token'])) {
            return false;
        }
        
        $userInfo = $this->getUserInfo($tokenData['access_token']);
        
        return $userInfo;
    }
    
    private function getAccessToken($code) {
        $postData = [
            'code' => $code,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $this->redirectUri,
            'grant_type' => 'authorization_code'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
    
    private function getUserInfo($accessToken) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://www.googleapis.com/oauth2/v2/userinfo');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
}
?>