<table cellspacing="0">
    <tr>
        <td id="mainmenu">
            <{if $block.currentcat|default:''}> <{$block.currentcat}> <{/if}>
            <{foreach item=category from=$block.categories|default:false}>
                <bdi dir="auto"><{$category.categoryLink}></bdi>
                <{if $category.items|default:''}>
                    <{foreach item=item from=$category.items|default:false}> <bdi dir="auto"><{$item.titleLink}></bdi> <{/foreach}>
                <{/if}>
            <{/foreach}>
        </td>
    </tr>
</table>
