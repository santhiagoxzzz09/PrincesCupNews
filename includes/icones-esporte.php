<?php
/** Ícones vetoriais locais; cor herdada da interface, sem dependências externas. */
function iconeEsporte(string $nome): string
{
    if ($nome === 'bola') {
        return '<i class="bi bi-bullseye sport-icon sport-icon-bola" aria-hidden="true"></i>';
    }
    if ($nome === 'assistencia') {
        return '<i class="bi bi-diagram-3 sport-icon sport-icon-assistencia" aria-hidden="true"></i>';
    }

    return '<svg class="sport-icon sport-icon-chuteira" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 12v11h25c1.1 0 2-1 2-2.2 0-2-1.5-3.1-4-3.6l-5.5-1.1-7-7.1c-1.1 2.6-2.6 4-4.5 4-1.9 0-3.7-.5-6-1Z"/><path d="M3 20h25M6 23v3h3v-3m7 0v3h3v-3m5 0v3h3v-3M15 11l-3 3m6 0-3 3m-5-2 5 5"/></svg>';
}
