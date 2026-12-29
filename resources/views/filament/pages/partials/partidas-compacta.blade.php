{{-- Tablet ou navegador com zoom: espaçamento menor para a tabela caber sem rolagem lateral. --}}
<style>
    @media (min-width: 640px) and (max-width: 1279px) {
        .fi-ta-table .fi-ta-header-cell,
        .fi-ta-table .fi-ta-text { padding-inline: .3rem !important; }
        .fi-ta-table .fi-ta-cell:has(.fi-ta-actions) { padding-inline: .6rem !important; }
        .fi-ta-table .fi-ta-header-cell,
        .fi-ta-table .fi-ta-text-item,
        .fi-ta-table .fi-ta-text-description { font-size: .75rem !important; }
        .fi-ta-table .fi-ta-header-cell { white-space: normal; }
    }
</style>
