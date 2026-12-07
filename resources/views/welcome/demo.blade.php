@if (config('app.demo_mode'))
    <section class="es-home-demo" aria-labelledby="home-demo-title">
        <p class="es-kicker">{{ __(
            \App\Constants\DemoConstant::LABEL_TRY_DEMO_KICKER
        ) }}</p>
        <h2 id="home-demo-title" class="es-section-title mt-2">{{ __(
            \App\Constants\DemoConstant::LABEL_TRY_DEMO
        ) }}</h2>
        <p class="es-home-demo-lede">{{ __(
            \App\Constants\DemoConstant::LABEL_TRY_DEMO_LEDE
        ) }}</p>

        <div class="es-home-demo-roles">
            @foreach (\App\Constants\DemoConstant::PICKS as $pick)
                <form
                    method="POST"
                    action="{{ route(\App\Constants\RouteConstant::DEMO_LOGIN) }}"
                    class="es-demo-role"
                >
                    @csrf
                    <input type="hidden" name="role" value="{{ $pick['role'] }}">
                    <button type="submit" class="es-demo-role-btn">
                        {{ __($pick['label']) }}
                    </button>
                    <span class="es-demo-role-detail">{{ __($pick['detail']) }}</span>
                </form>
            @endforeach
        </div>
    </section>
@endif
