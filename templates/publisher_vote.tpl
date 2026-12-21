<form class="publisher-vote" method="post" action="<{$smarty.const.PUBLISHER_URL}>/vote.php">
    <{securityToken}>
    <input type="hidden" name="op" value="save">
    <input type="hidden" name="source" value="1">
    <input type="hidden" name="itemid" value="<{$item2.itemid}>">
    <{if $rating_5stars|default:false}>
        <div class="blog_ratingblock">
            <div id="unit_long<{$item2.itemid}>">
                <div id="unit_ul<{$item2.itemid}>" class="blog_unit-rating ">
                    <div class="blog_current-rating" style="width:<{$item.rating.size}>;"><{$item.rating.text}></div>
                    <div>
                        <button class="blog_r1-unit rater" type="submit" name="rating" value="1" title="<{$smarty.const._MA_PUBLISHER_RATING1}>">1</button>
                    </div>
                    <div>
                        <button class="blog_r2-unit rater" type="submit" name="rating" value="2" title="<{$smarty.const._MA_PUBLISHER_RATING2}>">2</button>
                    </div>
                    <div>
                        <button class="blog_r3-unit rater" type="submit" name="rating" value="3" title="<{$smarty.const._MA_PUBLISHER_RATING3}>">3</button>
                    </div>
                    <div>
                        <button class="blog_r4-unit rater" type="submit" name="rating" value="4" title="<{$smarty.const._MA_PUBLISHER_RATING4}>">4</button>
                    </div>
                    <div>
                        <button class="blog_r5-unit rater" type="submit" name="rating" value="5" title="<{$smarty.const._MA_PUBLISHER_RATING5}>">5</button>
                    </div>
                </div>
                <div>
                    <{$item.rating.text}>
                </div>
            </div>
        </div>
    <{/if}>
    <{if $rating_10stars|default:false}>
        <div class="blog_ratingblock">
            <div id="unit_long<{$item2.itemid}>">
                <div id="unit_ul<{$item2.itemid}>" class="blog_unit-rating-10">
                    <div class="blog_current-rating" style="width:<{$item.rating.size}>;"></div>
                    <div>
                        <button class="blog_r1-unit rater" type="submit" name="rating" value="1" title="<{$smarty.const._MA_PUBLISHER_RATING_10_1}>">1</button>
                    </div>
                    <div>
                        <button class="blog_r2-unit rater" type="submit" name="rating" value="2" title="<{$smarty.const._MA_PUBLISHER_RATING_10_2}>">2</button>
                    </div>
                    <div>
                        <button class="blog_r3-unit rater" type="submit" name="rating" value="3" title="<{$smarty.const._MA_PUBLISHER_RATING_10_3}>">3</button>
                    </div>
                    <div>
                        <button class="blog_r4-unit rater" type="submit" name="rating" value="4" title="<{$smarty.const._MA_PUBLISHER_RATING_10_4}>">4</button>
                    </div>
                    <div>
                        <button class="blog_r5-unit rater" type="submit" name="rating" value="5" title="<{$smarty.const._MA_PUBLISHER_RATING_10_5}>">5</button>
                    </div>
                    <div>
                        <button class="blog_r6-unit rater" type="submit" name="rating" value="6" title="<{$smarty.const._MA_PUBLISHER_RATING_10_6}>">6</button>
                    </div>
                    <div>
                        <button class="blog_r7-unit rater" type="submit" name="rating" value="7" title="<{$smarty.const._MA_PUBLISHER_RATING_10_7}>">7</button>
                    </div>
                    <div>
                        <button class="blog_r8-unit rater" type="submit" name="rating" value="8" title="<{$smarty.const._MA_PUBLISHER_RATING_10_8}>">8</button>
                    </div>
                    <div>
                        <button class="blog_r9-unit rater" type="submit" name="rating" value="9" title="<{$smarty.const._MA_PUBLISHER_RATING_10_9}>">9</button>
                    </div>
                    <div>
                        <button class="blog_r10-unit rater" type="submit" name="rating" value="10" title="<{$smarty.const._MA_PUBLISHER_RATING_10_10}>">10</button>
                    </div>
                </div>
                <div>
                    <{$item.rating.text}>
                </div>
            </div>
        </div>
    <{/if}>
    <{if $rating_10num|default:false}>
        <div class="blog_ratingblock">
            <div id="unit_long<{$item2.itemid}>">
                <div id="unit_ul<{$item2.itemid}>" class="blog_unit-rating-10numeric">
                    <button class="blog-rater-numeric <{if $item.rating.avg_rate_value >=1}>blog-rater-numeric-active<{/if}>" type="submit" name="rating" value="1">1</button>
                    <button class="blog-rater-numeric <{if $item.rating.avg_rate_value >=2}>blog-rater-numeric-active<{/if}>" type="submit" name="rating" value="2">2</button>
                    <button class="blog-rater-numeric <{if $item.rating.avg_rate_value >=3}>blog-rater-numeric-active<{/if}>" type="submit" name="rating" value="3">3</button>
                    <button class="blog-rater-numeric <{if $item.rating.avg_rate_value >=4}>blog-rater-numeric-active<{/if}>" type="submit" name="rating" value="4">4</button>
                    <button class="blog-rater-numeric <{if $item.rating.avg_rate_value >=5}>blog-rater-numeric-active<{/if}>" type="submit" name="rating" value="5">5</button>
                    <button class="blog-rater-numeric <{if $item.rating.avg_rate_value >=6}>blog-rater-numeric-active<{/if}>" type="submit" name="rating" value="6">6</button>
                    <button class="blog-rater-numeric <{if $item.rating.avg_rate_value >=7}>blog-rater-numeric-active<{/if}>" type="submit" name="rating" value="7">7</button>
                    <button class="blog-rater-numeric <{if $item.rating.avg_rate_value >=8}>blog-rater-numeric-active<{/if}>" type="submit" name="rating" value="8">8</button>
                    <button class="blog-rater-numeric <{if $item.rating.avg_rate_value >=9}>blog-rater-numeric-active<{/if}>" type="submit" name="rating" value="9">9</button>
                    <button class="blog-rater-numeric <{if $item.rating.avg_rate_value >=10}>blog-rater-numeric-active<{/if}>" type="submit" name="rating" value="10">10</button>
                </div>
                <div class='left'>
                    <{$item.rating.text}>
                </div>
            </div>
        </div>
    <{/if}>
    <{if $rating_likes|default:false}>
        <div class="blog_ratingblock">
            <button class="blog-rate-dislike" aria-label="<{$smarty.const._MA_PUBLISHER_RATING_DISLIKE}>" type="submit" name="rating" value="-1" title="<{$smarty.const._MA_PUBLISHER_RATING_DISLIKE}>">
                    <span class="btn btn-danger  btn-xs">
                <{$item2.rating.dislikes|default:0}> <i class="fa-solid fa-thumbs-down fa-lg"></i>
                    </span>
            </button>
            <button class="blog-rate-like" aria-label="<{$smarty.const._MA_PUBLISHER_RATING_LIKE}>" type="submit" name="rating" value="1" title="<{$smarty.const._MA_PUBLISHER_RATING_LIKE}>">
                  <span class="btn btn-success  btn-xs">
                 <i class="fa-solid fa-thumbs-up fa-lg"></i> <{$item2.rating.likes|default:0}>
                    </span>
            </button>
        </div>
    <{/if}>
    <{if $rating_reaction|default:false}>
        <div class="blog_ratingblock">
                <button class="blog-rate-reaction" type="submit" name="rating" value="1" title="<{$smarty.const._MA_PUBLISHER_RATING1}>">
                    <img class='blog-btn-icon' src='<{$blog_icon_url_16}>/like20.png' alt='<{$smarty.const._MA_PUBLISHER_REACTION_LIKE}>' title='<{$smarty.const._MA_PUBLISHER_REACTION_LIKE}>'>(<{$item.rating.likes|default:0}>)</button>
                <button class="blog-rate-reaction" type="submit" name="rating" value="2" title="<{$smarty.const._MA_PUBLISHER_RATING2}>">
                    <img class='blog-btn-icon' src='<{$blog_icon_url_16}>/love20.png' alt='<{$smarty.const._MA_PUBLISHER_REACTION_LOVE}>' title='<{$smarty.const._MA_PUBLISHER_REACTION_LOVE}>'>(<{$item.rating.love|default:0}>)</button>
                <button class="blog-rate-reaction" type="submit" name="rating" value="3" title="<{$smarty.const._MA_PUBLISHER_RATING3}>">
                    <img class='blog-btn-icon' src='<{$blog_icon_url_16}>/smile20.png' alt='<{$smarty.const._MA_PUBLISHER_REACTION_HAHA}>' title='<{$smarty.const._MA_PUBLISHER_REACTION_HAHA}>'>(<{$item.rating.smile|default:0}>)</button>
                <button class="blog-rate-reaction" type="submit" name="rating" value="4" title="<{$smarty.const._MA_PUBLISHER_RATING4}>">
                    <img class='blog-btn-icon' src='<{$blog_icon_url_16}>/wow20.png' alt='<{$smarty.const._MA_PUBLISHER_REACTION_WOW}>' title='<{$smarty.const._MA_PUBLISHER_REACTION_WOW}>'>(<{$item.rating.wow|default:0}>)</button>
                <button class="blog-rate-reaction" type="submit" name="rating" value="5" title="<{$smarty.const._MA_PUBLISHER_RATING5}>">
                    <img class='blog-btn-icon' src='<{$blog_icon_url_16}>/sad20.png' alt='<{$smarty.const._MA_PUBLISHER_REACTION_SAD}>' title='<{$smarty.const._MA_PUBLISHER_REACTION_SAD}>'>(<{$item.rating.sad|default:0}>)</button>
                <button class="blog-rate-reaction" type="submit" name="rating" value="6" title="<{$smarty.const._MA_PUBLISHER_RATING5}>">
                    <img class='blog-btn-icon' src='<{$blog_icon_url_16}>/angry20.png' alt='<{$smarty.const._MA_PUBLISHER_REACTION_ANGRY}>' title='<{$smarty.const._MA_PUBLISHER_REACTION_ANGRY}>'>(<{$item.rating.angry|default:0}>)</button>
        </div>
    <{/if}>
</form>
