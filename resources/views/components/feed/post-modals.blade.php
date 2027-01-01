@inject('accountSwitcherService', 'App\Services\AccountSwitcherService')

@php($authors = $accountSwitcherService->authors())

<div
    x-data="postModals()"
    x-on:post-modal.window="open($event.detail)"
    x-on:post-edited.window="settle($event.detail)"
    x-on:post-deleted.window="settle($event.detail)"
    x-on:post-reposted.window="settle($event.detail)"
    x-on:post-pinned.window="settle($event.detail)"
    x-on:user-blocked.window="settleBlock($event.detail)"
    x-on:user-actions-failed.window="busy = false"
>
    <x-dialog-modal id="post-edit" maxWidth="md">
        <x-slot:title>
            {{ __('Edit Post') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <x-textarea class="w-full" rows="4" x-model="content" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmEdit()" x-bind:disabled="busy">
                    {{ __('Save') }}
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="post-pin" maxWidth="md">
        <x-slot:title>
            {{ __('Pin Post') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <p>{{ __('This will appear at the top of your profile and replace any previously pinned post.') }}</p>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmPin()" x-bind:disabled="busy">
                    {{ __('Pin') }}
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="post-unpin" maxWidth="md">
        <x-slot:title>
            {{ __('Unpin Post') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <p>{{ __('This will no longer appear at the top of your profile.') }}</p>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmPin()" x-bind:disabled="busy">
                    {{ __('Unpin') }}
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="post-delete" maxWidth="md">
        <x-slot:title>
            {{ __('Delete Post') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <p>{{ __('Are you sure you want to delete this post?') }}</p>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmDelete()" x-bind:disabled="busy">
                    {{ __('Delete') }}
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="post-quote" maxWidth="md">
        <x-slot:title>
            {{ __('Quote Post') }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                @if ($authors->count() > 1)
                    <div>
                        <x-label for="quote-author" :value="__('Post As')" />

                        <x-select id="quote-author" class="mt-1" x-ref="quoteAuthor">
                            @foreach ($authors as $author)
                                <option value="{{ $author->slug }}" @selected($loop->first)>{{ $author->username }}</option>
                            @endforeach
                        </x-select>
                    </div>
                @endif

                <x-textarea class="w-full" rows="4" placeholder="{{ __('Add a comment') }}" x-model="content" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmQuote()" x-bind:disabled="busy">
                    {{ __('Quote') }}
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="post-block" maxWidth="md">
        <x-slot:title>
            <span x-text="(author.blocked ? {{ Js::from(__('Unblock :x')) }} : {{ Js::from(__('Block :x')) }}).replace(':x', () => author.name)"></span>
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <p x-text="author.blocked ? {{ Js::from(__('They will be able to follow you and view your posts.')) }} : {{ Js::from(__('They will be able to see your public posts, but will no longer be able to engage with them. They will also not be able to follow or message you, and you will not see notifications from them.')) }}"></p>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmBlock()" x-bind:disabled="busy">
                    <span x-text="author.blocked ? {{ Js::from(__('Unblock')) }} : {{ Js::from(__('Block')) }}"></span>
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>
</div>

<x-feed.glyph-info />

@auth
    <x-report-modal subject="post" max-width="md" :title="__('Report Post')" :reasons="App\Enums\ReportReason::offeredForPost()" />
@endauth
