@include('errors.status', [
    'code' => \App\Constants\AppConstant::APP_NAME,
    'heading' => \App\Constants\StatusPageConstant::LABEL_OFFLINE,
    'message' => \App\Constants\StatusPageConstant::BODY_OFFLINE,
    'showRetry' => true,
])
