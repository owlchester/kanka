<x-dialog id="language-select-modal" :title="__('footer.language-switcher.title')">
    <form method="POST" action="{{ route('locale.update') }}">
        @csrf
        <div class="grid grid-cols-2 gap-4">
            <ul class="list-none p-0 m-0">
                <li class="py-2">
                    <button type="submit" name="lang" value="en-US" class="text-link cursor-pointer bg-transparent border-0 p-0 text-left">
                        US English
                    </button>
                </li>
                <li class="py-2">
                    <button type="submit" name="lang" value="en" class="text-link cursor-pointer bg-transparent border-0 p-0 text-left">
                        UK English
                    </button>
                </li>
                <li class="py-2">
                    <button type="submit" name="lang" value="pt-BR" class="text-link cursor-pointer bg-transparent border-0 p-0 text-left">
                        Português do Brasil
                    </button>
                </li>
            </ul>
            <ul class="list-none p-0 m-0">
                <li class="py-2">
                    <button type="submit" name="lang" value="de" class="text-link cursor-pointer bg-transparent border-0 p-0 text-left">
                        Deutsch
                    </button>
                </li>
                <li class="py-2">
                    <button type="submit" name="lang" value="fr" class="text-link cursor-pointer bg-transparent border-0 p-0 text-left">
                        Français
                    </button>
                </li>
                <li class="py-2">
                    <button type="submit" name="lang" value="es" class="text-link cursor-pointer bg-transparent border-0 p-0 text-left">
                        Español
                    </button>
                </li>
            </ul>
        </div>
        <div class="text-left w-full my-4">
            {{ __('footer.language-switcher.other') }}
        </div>
        <div class="w-full">
            <div class="grid grid-cols-2 gap-4">
                <ul class="list-none p-0 m-0">
                    <li class="py-2">
                        <button type="submit" name="lang" value="it" class="text-link cursor-pointer bg-transparent border-0 p-0 text-left">
                            Italiano
                        </button>
                    </li>
                    <li class="py-2">
                        <button type="submit" name="lang" value="pl" class="text-link cursor-pointer bg-transparent border-0 p-0 text-left">
                            Polska
                        </button>
                    </li>
                </ul>
                <ul class="list-none p-0 m-0">
                    <li class="py-2">
                        <button type="submit" name="lang" value="ru" class="text-link cursor-pointer bg-transparent border-0 p-0 text-left">
                            Pусский
                        </button>
                    </li>
                    <li class="py-2">
                        <button type="submit" name="lang" value="sk" class="text-link cursor-pointer bg-transparent border-0 p-0 text-left">
                            Slovenský
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </form>
</x-dialog>
