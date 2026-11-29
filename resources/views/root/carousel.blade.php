<style>
	.carousel-showmanymoveone .carousel-control {
	  width: 4%;
	  background-image: none;
	}
	.carousel-showmanymoveone .carousel-control.left {
	  margin-left: 15px;
	}
	.carousel-showmanymoveone .carousel-control.right {
	  margin-right: 15px;
	}
	.carousel-showmanymoveone .cloneditem-1,
	.carousel-showmanymoveone .cloneditem-2,
	.carousel-showmanymoveone .cloneditem-3 {
	  display: none;
	}

	@media all and (min-width: 768px) {
	  .carousel-showmanymoveone .carousel-inner > .active.left,
	  .carousel-showmanymoveone .carousel-inner > .prev {
		left: -50%;
	  }
	  .carousel-showmanymoveone .carousel-inner > .active.right,
	  .carousel-showmanymoveone .carousel-inner > .next {
		left: 50%;
	  }
	  .carousel-showmanymoveone .carousel-inner > .left,
	  .carousel-showmanymoveone .carousel-inner > .prev.right,
	  .carousel-showmanymoveone .carousel-inner > .active {
		left: 0;
	  }
	  .carousel-showmanymoveone .carousel-inner .cloneditem-1 {
		display: block;
	  }
	}

	@media all and (min-width: 768px) and (transform-3d), all and (min-width: 768px) and (-webkit-transform-3d) {
	  .carousel-showmanymoveone .carousel-inner > .item.active.right,
	  .carousel-showmanymoveone .carousel-inner > .item.next {
		-webkit-transform: translate3d(50%, 0, 0);
				transform: translate3d(50%, 0, 0);
		left: 0;
	  }
	  .carousel-showmanymoveone .carousel-inner > .item.active.left,
	  .carousel-showmanymoveone .carousel-inner > .item.prev {
		-webkit-transform: translate3d(-50%, 0, 0);
				transform: translate3d(-50%, 0, 0);
		left: 0;
	  }
	  .carousel-showmanymoveone .carousel-inner > .item.left,
	  .carousel-showmanymoveone .carousel-inner > .item.prev.right,
	  .carousel-showmanymoveone .carousel-inner > .item.active {
		-webkit-transform: translate3d(0, 0, 0);
				transform: translate3d(0, 0, 0);
		left: 0;
	  }
	}

	@media all and (min-width: 992px) {
	  .carousel-showmanymoveone .carousel-inner > .active.left,
	  .carousel-showmanymoveone .carousel-inner > .prev {
		left: -25%;
	  }
	  .carousel-showmanymoveone .carousel-inner > .active.right,
	  .carousel-showmanymoveone .carousel-inner > .next {
		left: 25%;
	  }
	  .carousel-showmanymoveone .carousel-inner > .left,
	  .carousel-showmanymoveone .carousel-inner > .prev.right,
	  .carousel-showmanymoveone .carousel-inner > .active {
		left: 0;
	  }
	  .carousel-showmanymoveone .carousel-inner .cloneditem-2,
	  .carousel-showmanymoveone .carousel-inner .cloneditem-3 {
		display: block;
	  }
	}

	@media all and (min-width: 992px) and (transform-3d), all and (min-width: 992px) and (-webkit-transform-3d) {
	  .carousel-showmanymoveone .carousel-inner > .item.active.right,
	  .carousel-showmanymoveone .carousel-inner > .item.next {
		-webkit-transform: translate3d(25%, 0, 0);
				transform: translate3d(25%, 0, 0);
		left: 0;
	  }
	  .carousel-showmanymoveone .carousel-inner > .item.active.left,
	  .carousel-showmanymoveone .carousel-inner > .item.prev {
		-webkit-transform: translate3d(-25%, 0, 0);
				transform: translate3d(-25%, 0, 0);
		left: 0;
	  }
	  .carousel-showmanymoveone .carousel-inner > .item.left,
	  .carousel-showmanymoveone .carousel-inner > .item.prev.right,
	  .carousel-showmanymoveone .carousel-inner > .item.active {
		-webkit-transform: translate3d(0, 0, 0);
				transform: translate3d(0, 0, 0);
		left: 0;
	  }
	}
	
</style>
<div class="carousel carousel-showmanymoveone"  id="carousel123">
	<div class="carousel-inner">
    @foreach ($books ?? [] as $b)
        @php
            $bookUrl = route('book.show', ['book' => $b->id]);
            if (!Auth::check() && $b->e_res_af_login_yn === 'Y') {
                $bookUrl = route('login', ['return_to' => $bookUrl]);
            }
            $imgUrl = asset('storage/cover_images/' . $b->inst . '/' . $b->cover_image);
            $imgAlt = $b->title . ' (' . $b->author . ')';
            $bookTxt = mb_strlen($imgAlt) > 40 ? mb_substr($imgAlt, 0, 38) . '..' : $imgAlt;
        @endphp
        <div class="item {{ $loop->first ? 'active' : '' }} img-fluid">
            <div class="col-xs-12 col-sm3-6 col-md3-3"><center>
                <a href="{{ $bookUrl }}">
                    <img src="{{ $imgUrl }}" width="200" height="300" alt="{{ $imgAlt }}">
                    <span style="display:block;width:auto;">{{ $bookTxt }}</span>
                </a>
            </center></div>
        </div>
    @endforeach
	
	</div>
	<a class="left carousel-control" href="#carousel123" data-slide="prev"><i class="glyphicon glyphicon-chevron-left"></i></a>
	<a class="right carousel-control" href="#carousel123" data-slide="next"><i class="glyphicon glyphicon-chevron-right"></i></a>
</div>

  <script>
  (function(){
  $('#carousel123').carousel({ interval: 3000 });
}());

(function(){
  $('.carousel-showmanymoveone .item').each(function(){
    var itemToClone = $(this);

    for (var i=1;i<Math.min(4, $(this).siblings().length + 1);i++) {
      itemToClone = itemToClone.next();

      // wrap around if at end of item collection
      if (!itemToClone.length) {
        itemToClone = $(this).siblings(':first');
      }

      // grab item, clone, add marker class, add to collection
      itemToClone.children(':first-child').clone()
        .addClass("cloneditem-"+(i))
        .appendTo($(this));
    }
  });
}());
</script>

 <script>
$(".carousel").on("touchstart", function(event){  // for swiping  
    var xClick = event.originalEvent.touches[0].pageX;
    $(this).one("touchmove", function(event){
        var xMove = event.originalEvent.touches[0].pageX;
        if( Math.floor(xClick - xMove) > 5 ){
            $(this).carousel('next');
        }
        else if( Math.floor(xClick - xMove) < -5 ){
            $(this).carousel('prev');
        }
    });
    
    $(".carousel").on("touchend", function(){
            $(this).off("touchmove");
    });
});
</script>