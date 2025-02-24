$(document).on('ready', function() {

    var knownBrackets = [2,4,8,16,32,64], // brackets with "perfect" proportions (full fields, no byes)

        exampleTeams  = _.shuffle(["افغانستان", "آرمنستان", "آذربایجان", "بنگلادش", "بوتان", "برونئی", "کمبوج", "چین", "قبرس", "جورجیا", "هند", "اندونزی", "ایران", "عراق", "اسرائیل", "ژاپن", "اردن", "کازاخستان", "کویت", "قرقیزستان", "لائوس", "لبنان", "مالزی", "مالدیو", "مغولستان", "میانمار (برمه)", "نپال", "کره شمالی", "عمان", "پاکستان", "فلسطین", "فیلیپین", "قطر", "روسیه", "عربستان سعودی", "سنگاپور", "کره جنوبی", "سریلانکا", "سوریه", "تایوان", "تاجیکستان", "تایلند", "ترکمنستان", "امارات متحده عربی", "ازبکستان", "ویتنام", "یمن"]), // because a bracket needs some teams!
        bracketCount = 0;console.log($(exampleTeams).length);

    /*
     * Build our bracket "model"
     */   function getBracket(base) {
        var closest = _.find(knownBrackets, function(k) { return k>=base; }),
            byes = closest-base;

        if(byes>0) base = closest;

        var brackets = [],
            teamMark = 0;

        // فقط مرحله اول را ایجاد می‌کنیم
        for(i=1;i<=base;i+=2) {
            brackets.push({
                teamnames: [exampleTeams[teamMark],exampleTeams[teamMark+1]],
                bracketNo: i,
                roundNo: 1,
                bye: false
            });
            teamMark+=2;
        }

        renderBrackets(brackets);
    }

    /*
     * Inject our brackets
     */   function renderBrackets(struct) {
        var group = $('<div class="group1" id="b'+bracketCount+'"></div>'),
            grouped = _.groupBy(struct, function(s) { return s.roundNo; });

        // فقط مرحله اول را نمایش می‌دهیم
        var round = $('<div class="r1"></div>');
        _.each(grouped[1], function(gg) {
            round.append('<div><div class="bracketbox"><span class="info1">'+gg.bracketNo+'</span><span class="teama">'+gg.teamnames[0]+'</span><span class="teamb">'+gg.teamnames[1]+'</span></div></div>');
        });
        group.append(round);

        // سایر مراحل خالی نگه داشته می‌شوند
        group.append('<div class="r2"></div>'); // مرحله بعدی
        group.append('<div class="r3"></div>'); // و سایر مراحل...

        $('#brackets').append(group);

        bracketCount++;
        $('html,body').animate({
            scrollTop: $("#b"+(bracketCount-1)).offset().top
        });
    }

    $('#add').on('click', function() {
        var opts = parseInt(prompt('Bracket size (number of teams):',32));

        if(!_.isNaN(opts) && opts <= _.last(knownBrackets))
            getBracket(opts);
        else
            alert('The bracket size you specified is not currently supported.');
        $('#clear').off('click');
        $('#clear').on('click',function(){
            $('#brackets').html("");
        });
    });


});