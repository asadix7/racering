<x-modern.ui.card data-glass="dense" class="ui-editor-section" data-editor-section="identity">
                <x-modern.ui.section-heading title="هویت تیم" description="نام، بازی و نشانی عمومی تیم" />
                @if ($team)<div class="ui-team-editor-current">@if ($team->avatar_path)<img class="ui-team-editor-avatar" src="{{ $team->avatar() }}" alt="" width="48" height="48">@else<x-modern.ui.avatar :name="$team->name" size="md" />@endif<div><strong><bdi>{{ $team->name }}</bdi></strong><p class="ui-muted">اطلاعات فعلی تیم</p></div></div>@endif
                <div class="ui-editor-fields">
                    @unless ($team)
                        <div class="ui-team-game-selector">
                        <div x-show="!gameCardsReady || gameSelectError" class="ui-team-game-native" x-on:atorit:form-errors.window="if ($el.querySelector('[aria-invalid=true]')) gameSelectError=true">
                        <x-modern.forms.select name="game_id" x-on:change="schedule('membership')" x-model="selectedGame" x-on:invalid="gameSelectError=true" label="بازی" required :error="$errors->first('game_id')">
                            <option value="">انتخاب بازی</option>
                            @foreach ($games as $game)
                                <option value="{{ $game->id }}" data-game-cover="{{ $game->coverUrl() ?? '' }}" @selected(is_scalar(old('game_id')) && (string) old('game_id') === (string) $game->id)>{{ $game->faName ?: $game->name }}</option>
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
