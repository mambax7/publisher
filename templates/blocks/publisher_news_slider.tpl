<{if $block.items|default:false}>
    <div class="row publisher-news-slider">
        <{foreach item=item from=$block.items}>
            <div class="col-lg-4 col-md-12 col-xl-4">
                <div class="card">
                    <div class="img-fix-height cover-image">
                        <img src="<{$item.image|escape}>" alt="<{$item.title}>">
                    </div>
                    <div class="card-body p-4">
                        <a href="<{$xoops_url}>/modules/publisher/item.php?itemid=<{$item.itemid}>" class="text-dark">
                            <h4 class="font-weight-semibold text-truncate mb-3" dir="auto"><{$item.title}></h4>
                        </a>
                        <div class="fix-max-height" dir="auto"><{$item.body|truncate:230}></div>
                        <br>
                        <a class="btn btn-primary btn-teal" href="<{$xoops_url}>/modules/publisher/item.php?itemid=<{$item.itemid}>">Read more</a>
                    </div>
                </div>
            </div>
        <{/foreach}>
    </div>
<{/if}>
