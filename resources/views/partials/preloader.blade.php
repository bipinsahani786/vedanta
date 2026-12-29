<div id="vpl" aria-hidden="true" data-target="#main-header .logo-img">
  <div class="vpl-bg"></div>
  <div class="vpl-wrap">
  <svg viewBox="520 260 600 780" xmlns="http://www.w3.org/2000/svg">
    <defs>
      <linearGradient id="vplN" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0d2c6b"/><stop offset="1" stop-color="#0a2551"/></linearGradient>
      <linearGradient id="vplW" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#d9dee8"/></linearGradient>
      <linearGradient id="vplO" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffab2e"/><stop offset="1" stop-color="#ee7d00"/></linearGradient>
      <linearGradient id="vplG" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffe680"/><stop offset="1" stop-color="#e3a100"/></linearGradient>
      <mask id="vplLeafMask" maskUnits="userSpaceOnUse" x="520" y="260" width="600" height="780">
        <path class="vpl-leaf-mask" d="M598 556Q690 720 778 905" fill="none" stroke="#fff" stroke-width="230" pathLength="420"/>
      </mask>
      <linearGradient id="vplShine" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".75"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>
      <mask id="vplTickMask" maskUnits="userSpaceOnUse" x="520" y="260" width="600" height="780">
        <path class="vpl-tick-mask" d="M785 1020Q880 790 1100 530" fill="none" stroke="#fff" stroke-width="210" pathLength="420"/>
      </mask>
    </defs>
    <!-- navy shield body (the blue behind the V in the real logo - keeps the logo visible on a WHITE header) -->
    <path class="vpl-fill" d="M556 462Q825 300 1094 462L1112 500V730Q1092 900 836 1027L822 1036L808 1027Q548 900 528 730V500Z" fill="url(#vplN)"/>
    <!-- shield -->
    <path class="vpl-shL" d="M531 499L529 501L529 729L536 770L546 798L555 816L572 843L595 871L641 914L714 968L806 1025L802 1011L781 971L697 915L655 882L610 838L599 824L584 799L569 762L563 723L563 536L565 534L623 534L625 532L625 501L621 499Z" fill="url(#vplW)"/>
    <path class="vpl-shR" d="M1114 500L1021 499L1019 501L1020 534L1080 535L1080 735L1074 765L1061 797L1036 835L995 877L935 924L862 973L838 1024L891 993L946 957L1018 901L1064 854L1090 815L1106 778L1111 760L1115 732Z" fill="url(#vplW)"/>
    <!-- white leaf: left arm of V -->
    <g class="vpl-leafg" mask="url(#vplLeafMask)">
      <path class="vpl-leaf" d="M585 564C650 572 740 640 810 787L762 890Q665 742 585 564Z" fill="url(#vplW)"/>
    </g>
    <!-- orange blade: right arm of V (draws itself, then pulses) -->
    <g class="vpl-blade"><g mask="url(#vplTickMask)">
      <path d="M1059 565C930 610 830 740 775 911L822 1002C895 860 975 700 1059 565Z" fill="url(#vplO)"/>
    </g></g>
    <!-- head -->
    <circle class="vpl-head" cx="822" cy="605" r="65" fill="url(#vplW)"/>
    <!-- gold arc -->
    <path class="vpl-arc" d="M555 462Q825 300 1095 462Q825 330 555 462Z" fill="url(#vplG)"/>
    <!-- graduation cap (lifts off, tilts, comes back; tassel swings) -->
    <g class="vpl-cap">
      <path d="M823 420L955 486L888 517V558Q823 492 757 558V520L690 486Z" fill="url(#vplW)"/>
      <g class="vpl-tassel">
        <path d="M936 497V540" stroke="#eef1f6" stroke-width="7" stroke-linecap="round" fill="none"/>
        <path d="M930 536H942L950 588Q936 594 922 588Z" fill="url(#vplW)"/>
      </g>
    </g>
    <!-- 3 stars -->
    <path class="vpl-star vpl-s1" d="M702.0 320.0L710.7 340.1L732.4 342.1L716.0 356.5L720.8 377.9L702.0 366.7L683.2 377.9L688.0 356.5L671.6 342.1L693.3 340.1Z" fill="url(#vplG)"/>
    <path class="vpl-star vpl-s2" d="M822.0 275.0L835.5 306.4L869.6 309.5L843.9 332.1L851.4 365.5L822.0 348.0L792.6 365.5L800.1 332.1L774.4 309.5L808.5 306.4Z" fill="url(#vplG)"/>
    <path class="vpl-star vpl-s3" d="M940.0 320.0L948.7 340.1L970.4 342.1L954.0 356.5L958.8 377.9L940.0 366.7L921.2 377.9L926.0 356.5L909.6 342.1L931.3 340.1Z" fill="url(#vplG)"/>
    <!-- graduation confetti burst when the cap lands -->
    <rect class="vpl-cf" x="815" y="455" width="28" height="15" rx="2.5" fill="#f5b81c" style="--dx:-230px;--dy:-150px;--r:200deg;animation-delay:1.400s"/><circle class="vpl-cf" cx="822" cy="458" r="10" fill="#ffffff" style="--dx:-150px;--dy:-230px;--r:-160deg;animation-delay:1.412s"/><rect class="vpl-cf" x="815" y="455" width="28" height="15" rx="2.5" fill="#f7931e" style="--dx:-60px;--dy:-260px;--r:120deg;animation-delay:1.424s"/><circle class="vpl-cf" cx="822" cy="458" r="10" fill="#ffe680" style="--dx:40px;--dy:-250px;--r:-220deg;animation-delay:1.436s"/><rect class="vpl-cf" x="815" y="455" width="28" height="15" rx="2.5" fill="#ffffff" style="--dx:140px;--dy:-235px;--r:180deg;animation-delay:1.448s"/><circle class="vpl-cf" cx="822" cy="458" r="10" fill="#f5b81c" style="--dx:230px;--dy:-160px;--r:-140deg;animation-delay:1.460s"/><circle class="vpl-cf" cx="822" cy="458" r="10" fill="#f7931e" style="--dx:-260px;--dy:-40px;--r:240deg;animation-delay:1.472s"/><rect class="vpl-cf" x="815" y="455" width="28" height="15" rx="2.5" fill="#ffe680" style="--dx:255px;--dy:-50px;--r:-200deg;animation-delay:1.484s"/><rect class="vpl-cf" x="815" y="455" width="28" height="15" rx="2.5" fill="#ffe680" style="--dx:-100px;--dy:-170px;--r:300deg;animation-delay:1.496s"/><rect class="vpl-cf" x="815" y="455" width="28" height="15" rx="2.5" fill="#f7931e" style="--dx:110px;--dy:-180px;--r:-260deg;animation-delay:1.508s"/><circle class="vpl-cf" cx="822" cy="458" r="10" fill="#ffffff" style="--dx:-190px;--dy:-100px;--r:-90deg;animation-delay:1.520s"/><circle class="vpl-cf" cx="822" cy="458" r="10" fill="#ffffff" style="--dx:190px;--dy:-110px;--r:110deg;animation-delay:1.532s"/>
    <!-- light shine sweeping over the finished logo -->
    <mask id="vplShapeMask" maskUnits="userSpaceOnUse" x="520" y="260" width="600" height="780"><g fill="#fff"><path d="M531 499L529 501L529 729L536 770L546 798L555 816L572 843L595 871L641 914L714 968L806 1025L802 1011L781 971L697 915L655 882L610 838L599 824L584 799L569 762L563 723L563 536L565 534L623 534L625 532L625 501L621 499Z"/><path d="M1114 500L1021 499L1019 501L1020 534L1080 535L1080 735L1074 765L1061 797L1036 835L995 877L935 924L862 973L838 1024L891 993L946 957L1018 901L1064 854L1090 815L1106 778L1111 760L1115 732Z"/><path d="M585 564C650 572 740 640 810 787L762 890Q665 742 585 564Z"/><path d="M1059 565C930 610 830 740 775 911L822 1002C895 860 975 700 1059 565Z"/><circle cx="822" cy="605" r="65"/></g></mask>
    <g mask="url(#vplShapeMask)"><rect class="vpl-shine" x="380" y="400" width="110" height="700" fill="url(#vplShine)"/></g>
    <!-- tiny sparkles -->
    <path class="vpl-sp vpl-sp1" d="M610.0 414.0L611.8 427.6L625.2 425.1L612.9 430.9L619.4 442.9L610.0 433.0L600.6 442.9L607.1 430.9L594.8 425.1L608.2 427.6Z" fill="#ffe680"/>
    <path class="vpl-sp vpl-sp2" d="M1040.0 387.0L1041.8 397.6L1052.4 396.0L1042.9 400.9L1047.6 410.5L1040.0 403.0L1032.4 410.5L1037.1 400.9L1027.6 396.0L1038.2 397.6Z" fill="#ffe680"/>
    <path class="vpl-sp vpl-sp3" d="M1075.0 748.0L1076.8 757.6L1086.4 756.3L1077.9 760.9L1082.1 769.7L1075.0 763.0L1067.9 769.7L1072.1 760.9L1063.6 756.3L1073.2 757.6Z" fill="#ffe680"/>
    <path class="vpl-sp vpl-sp4" d="M575.0 789.0L576.8 797.6L585.5 796.6L577.9 800.9L581.5 808.9L575.0 803.0L568.5 808.9L572.1 800.9L564.5 796.6L573.2 797.6Z" fill="#ffe680"/>
  </svg>
  </div>
</div>
