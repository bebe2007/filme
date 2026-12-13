<section class="content" id="continueSection" hidden aria-labelledby="continueHeading"><div class="section-head"><div><p class="eyebrow">În browserul tău</p><h2 id="continueHeading">Continuă vizionarea</h2></div><button class="text-btn" data-clear-progress>Șterge istoricul</button></div><div class="continue-grid" id="continueItems"></div></section>
<?php
$dailySections=[
 'movies'=>['id'=>'filme-noi','param'=>'filme','heading'=>'Filme noi în catalog'],
 'tv'=>['id'=>'seriale-noi','param'=>'seriale','heading'=>'Seriale noi în catalog'],
];
foreach($dailySections as $kind=>$section):
 $daily=$homeDaily[$kind];
 $items=$daily['items'];
 $pageUrl=static function($number)use($section,$homeDaily){
     $params=['filme'=>$homeDaily['movies']['page'],'seriale'=>$homeDaily['tv']['page']];
     $params[$section['param']]=$number;
     $params=array_filter($params,static fn($page)=>$page>1);
     return '/'.($params?'?'.http_build_query($params):'').'#'.$section['id'];
 };
?>
<section class="content home-shelf home-daily home-daily-<?=e($kind)?>" id="<?=e($section['id'])?>" aria-labelledby="<?=e($section['id'])?>-titlu">
 <div class="section-head"><div><h2 id="<?=e($section['id'])?>-titlu"><?=icon($kind==='tv'?'tv':'film')?> <?=e($section['heading'])?></h2><?php if (!empty($daily['date'])): ?>
 <p>Adăugate pe <time datetime="<?=e($daily['date'])?>"><?=e(implode('.',array_reverse(explode('-',$daily['date']))))?></time></p>
 <?php endif; ?></div>
 <?php if($items): ?><span class="daily-total"><?=ro_number($daily['total'])?> <?=$kind==='tv'?($daily['total']===1?'serial':'seriale'):($daily['total']===1?'film':'filme')?></span><?php endif; ?></div>
 <?php if($items):include __DIR__.'/grid.php';else:?><p class="status">Lista nu este disponibilă momentan.</p><?php endif;?>
 <?php if($daily['pages']>1):?><nav class="pagination" aria-label="<?=e('Pagini — '.$section['heading'])?>">
 <?php if($daily['page']>1):?><a href="<?=e($pageUrl($daily['page']-1))?>" aria-label="Pagina precedentă">‹</a><?php endif;?>
 <?php foreach(pagination_window($daily['page'],$daily['pages']) as $number):?>
 <?php if($number==='…'):?><span>…</span><?php else:?><a href="<?=e($pageUrl($number))?>"<?=$number==$daily['page']?' class="active" aria-current="page"':''?>><?=(int)$number?></a><?php endif;?>
 <?php endforeach;?>
 <?php if($daily['page']<$daily['pages']):?><a href="<?=e($pageUrl($daily['page']+1))?>" aria-label="Pagina următoare">›</a><?php endif;?>
 </nav><?php endif;?>
</section>
<?php endforeach;?>
<section class="content home-shelf" id="filme-cu-note-mari">
 <div class="section-head"><div><h2><?=icon('star')?> Filme cu note mari</h2><p>Când nu știu ce film să aleg, mă uit și la ce au apreciat alți spectatori. Aici am pus filme cu note mari pe IMDb și cu cel puțin 1.000 de voturi. Lângă fiecare poster găsești titlul, anul și câteva rânduri despre poveste, ca să-ți faci o idee înainte să deschizi pagina filmului și să vezi trailerul.</p></div><a class="section-more" href="<?=e(catalog_link(['tip'=>'movies','sort'=>'rating','voturi'=>1000]))?>">Explorează selecția <?=icon('arrow')?></a></div>
 <div class="episode-grid ranked-film-grid">
 <?php foreach(catalog_filter_items($homeMovieTop) as $ratedFilm):
   $name=trim((string)($ratedFilm['original_title']??''))?: (trim((string)($ratedFilm['title']??''))?:title_name($ratedFilm));$id=$ratedFilm['imdb_id'];$path=title_path($ratedFilm);
   $summary=isset(editorial_entries()[$id])||!empty($ratedFilm['editorial']['description'])||strpos(strtolower((string)($ratedFilm['description_language']??'')),'ro')===0?editorial_summary($ratedFilm):'';
 ?>
 <article class="episode ranked-film">
   <a class="episode-media ranked-poster" href="<?=e($path)?>" aria-label="<?=e($name)?>">
     <img src="<?=e(item_poster_url($ratedFilm))?>" alt="" width="342" height="513" loading="lazy" decoding="async" <?=poster_attributes($ratedFilm)?>>
     <span class="episode-play"><?=icon('play')?></span>
   </a>
   <div class="episode-content"><p class="episode-top"><span class="episode-rating"><?=icon('star')?> <?=e(number_format((float)$ratedFilm['rating'],1,',',''))?> IMDb</span><?php if(!empty($ratedFilm['year'])):?><span><?=(int)$ratedFilm['year']?></span><?php endif;?></p>
     <h3 class="episode-title"><a href="<?=e($path)?>"><?=e($name)?></a></h3>
     <p class="episode-description"<?=$summary===''?' data-ranked-summary="'.e($id).'"':''?>><?=e($summary?:'Descrierea în română nu este încă disponibilă.')?></p>
   </div>
 </article>
 <?php endforeach;?>
 </div>
</section>
<section class="content explore-section" aria-labelledby="exploreHeading"><div class="section-head"><div><p class="eyebrow">După gen</p><h2 id="exploreHeading">Ce vedem azi?</h2></div></div><div class="genre-shortcuts"><?php foreach(['Action','Thriller','Comedy','Drama','Sci-Fi','Documentary'] as $g):?><a href="<?=e(catalog_link(['gen'=>$g]))?>"><?=e(genre_label($g))?> <?=icon('arrow')?></a><?php endforeach;?></div><a class="text-btn" href="<?=e(catalog_link(['q'=>'','format'=>'feature']))?>">Vezi lungmetrajele <?=icon('arrow')?></a></section>
