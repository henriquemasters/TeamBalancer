<div class="space-y-5 text-sm leading-6 text-gray-700 dark:text-gray-200">
    <div class="space-y-2">
        <p>
            A distribuição <strong>tenta montar a melhor alocação possível</strong> considerando <strong>capacidade dos boxes</strong>,
            <strong>incompatibilidades</strong> entre colaboradores, <strong>equilíbrio</strong> de produtividade e histórico de <strong>rotação</strong>.
        </p>

        <p>
            <strong>O histórico funciona como uma preferência:</strong> se um colaborador já caiu em determinado box no ciclo atual,
            o sistema tenta colocá-lo em outro box antes de repetir.
        </p>
    </div>

    <div class="space-y-2">
        <p class="font-semibold text-gray-950 dark:text-white">Ciclo de rotatividade</p>

        <p>
            Cada colaborador possui seu próprio ciclo. Enquanto ele ainda não passou por todos os boxes, o sistema entende que isso é menos desejável e tenta evitar colocá-lo novamente no mesmo box.
            Quando ele completa todos os boxes, o ciclo desse colaborador recomeça.
        </p>
    </div>

    <div class="space-y-2">
        <p class="font-semibold text-gray-950 dark:text-white">Exemplo</p>

        <p>
            Se João já passou pelo Box 1, o sistema prefere colocá-lo no Box 2 ou no Box 3. Mas se só o Box 1 produzir
            uma distribuição válida ou mais equilibrada, João ainda pode ser alocado no Box 1.
        </p>
    </div>
</div>
