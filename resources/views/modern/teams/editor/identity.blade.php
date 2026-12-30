<x-modern.ui.card data-glass="dense" class="ui-editor-section" data-editor-section="identity">
                <x-modern.ui.section-heading title="هویت تیم" description="نام، بازی و نشانی عمومی تیم" />
                @if ($team)<div class="ui-team-editor-current">@if ($team->avatar_path)<img class="ui-team-editor-avatar" src="{{ $team->avatar() }}" alt="" width="48" height="48">@else<x-modern.ui.avatar :name="$team->name" size="md" />@endif<div><strong><bdi>{{ $team->name }}</bdi></strong><p class="ui-muted">اطلاعات فعلی تیم</p></div></div>@endif
                <div class="ui-editor-fields">
                    @unless ($team)
                        <div class="ui-team-game-selector">
                        <div x-show="!gameCardsReady || gameSelectError" class="ui-team-game-native" >
                        <x-modern.forms.select name="game_id" x-on:change="schedule('membership')" x-model="selectedGame" x-on:invalid="gameSelectError=true; $nextTick(() => $el.focus())" label="بازی" required :error="$errors->first('game_id')">
                            <option value="">انتخاب بازی</option>
                            @foreach ($games as $game)
                                <option value="{{ $game->id }}" data-game-cover="{{ $game->coverUrl() ?? '' }}" @if($memberships->has($game->id)) data-membership-url="{{ route('dashboard.teams.membership.index', ['team'=>$memberships->get($game->id)->public_id]) }}" @endif @selected(is_scalar(old('game_id')) && (string) old('game_id') === (string) $game->id)>{{ $game->faName ?: $game->name }}</option>
                            @endforeach
                        </x-modern.forms.select>
                        </div>
                        <div x-cloak x-show="gameCardsReady">
                        <span class="ui-field-label">انتخاب بازی <span aria-hidden="true">*</span></span>
                        <div class="ui-team-game-choices" x-cloak role="group" aria-label="انتخاب تصویری بازی">
                            @foreach ($games as $game)
                                <button type="button" class="ui-team-game-choice" data-game-choice="{{ $game->id }}" x-bind:aria-pressed="selectedGame === $el.dataset.gameChoice" x-on:click="chooseGame($el.dataset.gameChoice)">
                                    <span class="ui-team-game-art">
                                        @if($game->coverUrl())<img src="{{ $game->coverUrl() }}" alt="" loading="lazy" decoding="async" x-on:error="$el.hidden=true">@endif
                                        <span class="ui-team-game-placeholder"><x-modern.ui.icon name="gamepad-2" /></span>
                                        <span class="ui-team-game-tick" aria-hidden="true"><x-modern.ui.icon name="check" /></span>
                                    </span>
                                    <span class="ui-team-game-label">{{ $game->faName ?: $game->name }}</span>
                                </button>
                            @endforeach
                        </div>
                        </div>
                        <x-modern.forms.editor-check kind="membership" />
                        <div x-cloak x-show="membershipUrl" class="tw:mt-2">
                            <x-modern.ui.button variant="secondary" data-ui-kit-open="create-membership-conflict" aria-controls="create-membership-conflict" aria-haspopup="dialog">بررسی عضویت فعلی</x-modern.ui.button>
                        </div>
                        <x-modern.feedback.dialog id="create-membership-conflict" title="در این بازی عضو تیم دیگری هستید" size="sm">
                            <p>برای ایجاد تیم جدید ابتدا وضعیت عضویت قبلی را تعیین کنید. خروج از تیم فقط از مسیر مجاز و با تأیید شما انجام می‌شود.</p>
                            <x-slot:actions><a class="ui-button" x-bind:href="membershipUrl" x-show="membershipUrl">مشاهده عضویت فعلی</a><x-modern.ui.button variant="secondary" data-ui-kit-close>انتخاب بازی دیگر</x-modern.ui.button></x-slot:actions>
                        </x-modern.feedback.dialog>
                        <noscript>
                            @foreach ($memberships as $membership)
                                <p><a href="{{ route('dashboard.teams.membership.index', ['team'=>$membership->public_id]) }}">بررسی عضویت در {{ $membership->name }}</a></p>
                            @endforeach
                        </noscript>
                        </div>
                    @endunless
                    <x-modern.forms.input name="name" label="نام تیم" required maxlength="255" dir="auto" :value="old('name', $team?->name)" :error="$errors->first('name')" />
                    <x-modern.forms.input name="username"  :label="$team ? 'نام کاربری عمومی تیم' : 'نام کاربری عمومی تیم (اختیاری)'" :required="(bool) $team" maxlength="30" dir="ltr" x-model="username" x-on:input="schedule('username')"
                        :value="old('username', $team?->username)" :error="$errors->first('username')"
                        hint="۳ تا ۳۰ نویسه انگلیسی کوچک، عدد، خط تیره یا زیرخط. هنگام ایجاد، در صورت خالی بودن خودکار تولید می‌شود." />
                </div>
                <x-modern.forms.editor-check kind="username" />
                <div class="ui-team-editor-url"><span>نشانی عمومی تیم</span><bdi dir="ltr" x-text="publicAddress">{{ url('/teams') }}/{{ $team?->username ?? '…' }}</bdi></div>
            </x-modern.ui.card>
