@include('errors.status', [
    'code' => '500',
    'heading' => \App\Constants\StatusPageConstant::LABEL_SERVER,
    'message' => \App\Constants\StatusPageConstant::BODY_SERVER,
    'showRetry' => true,
])
