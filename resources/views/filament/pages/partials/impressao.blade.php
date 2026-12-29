{{--
    Impressão com o tema escuro: o navegador não imprime o fundo, então o texto branco
    do tema sumiria no papel. Aqui a folha sai sempre com texto escuro e fundo branco.
--}}
<style>
    @media print {
        html.dark { color-scheme: light; }
        html.dark, html.dark body { background: #fff !important; }
        html.dark body * {
            color: #111 !important;
            background-color: transparent !important;
            box-shadow: none !important;
        }
        html.dark body .ck-alerta { color: rgb(180,83,9) !important; }
    }
</style>
