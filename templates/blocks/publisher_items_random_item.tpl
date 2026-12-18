<{foreach item=item from=$block.items|default:null}>
    <{if isset($item.display_item_image) && $item.display_item_image === '1'}>
       <a href="<{$item.url}>"><img src="<{$item.item_image}>" alt="<{$item.alt}>" title="<{$item.alt}>" style="padding:5px;" align=left></a><br>
    <{/if}>
    <strong dir="auto"><{$item.titlelink}></strong><br>
         <{if isset($item.display_summary) && $item.display_summary === '1'}><bdi dir="auto"><{$item.content|default:''}></bdi><br><{/if}>
      <small>
          <{if $item.display_categorylink === '1'}> <{$item.lang_category}> : <bdi dir="auto"><{$item.categorylink}></bdi> |<{/if}>
          <{if $item.display_poster === '1'}> <{$item.lang_poster}> <{$item.poster}> | <{/if}>
          <{if $item.display_date === '1'}> <{$item.date}> | <{/if}>
          <{if $item.display_hits === '1'}> <{$item.hits}> | <{/if}>
          <{if $item.display_comment|default:'' == '1' && $item.cancomment|default:false && $item.comment|default:0 != -1}> <{$item.comment}> <{/if}>
      </small>

    <{if isset($item.display_lang_fullitem) && $item.display_lang_fullitem == '1'}>
      <div align="right">
        <a href='<{$item.url|default:''}>'><{$item.lang_fullitem|default:''}></a>
      </div>
    <{/if}>
    <br><br>
<{/foreach}>
