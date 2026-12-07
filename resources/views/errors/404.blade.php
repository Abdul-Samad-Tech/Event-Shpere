@include('errors.status', [
    'code' => '404',
    'heading' => \App\Constants\StatusPageConstant::LABEL_NOT_FOUND,
    'message' => \App\Constants\StatusPageConstant::BODY_NOT_FOUND,
    'showEvents' => true,
])
