@php $isAr = session('locale', 'ar') === 'ar'; @endphp

<div data-portal-section="fulfilment-model" id="fulfilment">
    <section class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl sm:text-3xl font-black text-white mb-6 lg:mb-8">
            {{ portal_content('how-it-works', 'fulfilment-model', 'title', 'Choose the fulfilment model that fits you', 'اختر نموذج التنفيذ المناسب لك') }}
        </h2>

        <div class="rounded-2xl overflow-hidden bg-[#1c1c1c] grid md:grid-cols-[1.5fr_2fr]">
            <div class="relative aspect-[4/3] md:aspect-auto">
                @php($fulfilmentModelImg = portal_image('how-it-works', 'fulfilment-model', 'photo', 'https://f.nooncdn.com/s/app/pr-comms/sell-with-us/02-fulfillment-model.jpg', 'A Nawy employee instructing a fleet of delivery vans', 'موظف ناوي يوجه أسطول توصيل'))
                <img src="{{ $fulfilmentModelImg['src'] }}"
                     alt="{{ $fulfilmentModelImg['alt'] }}"
                     class="absolute inset-0 w-full h-full object-cover">
            </div>
            <div class="pt-8 px-6 pb-8 md:pt-10 md:px-10 md:pb-10">
                <h3 class="text-white font-black text-lg lg:text-xl text-pretty">
                    {{ portal_content('how-it-works', 'fulfilment-model', 'subtitle',
                        'Covers storage, packing, shipping, returns and exchanges — with great delivery that keeps customers coming back.',
                        'يشمل التخزين، التعبئة، الشحن، الإرجاع، والاستبدال — وتوصيل ممتاز يضمن عودة العملاء مرة بعد مرة.') }}
                </h3>
                <p class="mt-4 text-gray-300 text-[14px] font-medium">
                    {{ portal_content('how-it-works', 'fulfilment-model', 'description',
                        'You can fulfil orders yourself (FBP) or leave it to Nawy with Fulfilled by Nawy (FBN).',
                        'يمكنك تنفيذ الطلبات بنفسك (FBP) أو ترك المهمة لناوي من خلال التنفيذ من قِبل ناوي (FBN).') }}
                </p>
                <p class="text-primary-500 font-black text-xs uppercase tracking-wider mt-5">{{ portal_content('how-it-works', 'fulfilment-model', 'tip_label', 'Pro tip:', 'نصيحة احترافية:') }}</p>
                <p class="text-gray-300 text-[14px] font-medium">
                    {{ portal_content('how-it-works', 'fulfilment-model', 'tip_text',
                        'You can mix models — pick the best one for each product to optimise your operations.',
                        'يمكنك الدمج بين النماذج — اختر أفضل نموذج لكل منتج لتحسين عملياتك.') }}
                </p>

                <div class="mt-8 flex flex-col gap-4 items-start sm:flex-row sm:items-center sm:gap-6">
                    @php($explainerVideosCta = portal_link('how-it-works', 'fulfilment-model', 'explainer_videos_button', 'Watch explainer videos', 'شاهد فيديوهات الشرح', 'https://www.youtube.com/@noonsellerlab7442/videos'))
                    <a target="_blank" rel="noopener" title="{{ portal_content('how-it-works', 'fulfilment-model', 'new_window_title', 'Opens in a new window', 'يفتح في نافذة جديدة') }}"
                       href="{{ $explainerVideosCta['url'] }}"
                       class="w-full sm:w-auto text-center bg-primary-600 hover:bg-primary-700 text-white font-black text-sm px-6 py-2.5 rounded-full transition-colors">
                        {{ $explainerVideosCta['label'] }}
                    </a>
                    @php($fulfilmentModelLearnMore = portal_link('how-it-works', 'fulfilment-model', 'learn_more_button', 'Learn more', 'اعرف أكثر', route('portal.fulfillment')))
                    <a href="{{ $fulfilmentModelLearnMore['url'] }}" class="inline-flex items-center gap-2 text-primary-500 font-bold text-sm">
                        {{ $fulfilmentModelLearnMore['label'] }}
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="18" class="{{ $isAr ? '-scale-x-100' : '' }}">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 8.25 21 12m0 0-3.75 3.75M21 12H3" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 mt-8 lg:mt-10">
        <div class="rounded-2xl overflow-hidden aspect-video">
            @php($fulfilmentModelVideo = portal_link('how-it-works', 'fulfilment-model', 'video', 'YouTube video player', 'مشغل فيديو يوتيوب', 'https://www.youtube.com/embed/t9a9ApEXCRc'))
            <iframe class="w-full h-full" src="{{ portal_video_embed_url($fulfilmentModelVideo['url']) }}" title="{{ $fulfilmentModelVideo['label'] }}"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
        </div>
    </section>
</div>
