var fs = require('fs'),
    args = require('system').args,
    page = require('webpage').create();
    

page.content = fs.read(args[1]);
var monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
var date = new Date();
var hours = date.getHours();
var meridian = 'AM';
if(hours > 12) {
    hours -= 12;
    meridian = 'PM';
}

var time = hours + ':' + date.getMinutes() + ' ' + meridian;
var dateString = monthNames[date.getMonth()] + ' ' + (date.getDay()<10?'0'+date.getDay():date.getDay()) + ', ' + date.getFullYear() + ' ' + time;

page.paperSize = {
    format: 'A4',
    orientation: 'portrait',
    margin: {
        top: '0cm',
        bottom: '0.5cm',
        left: '0.5cm',
        right: '0.5cm',
    },
    footer: {
        height: "1.5cm",
        contents: phantom.callback(function(pageNum, numPages) {
            return '<div style="text-align:center">'+
            'Page ' + pageNum +
            '<h2 style="font-weight: 600;margin: 5px 0">CONFIDENTIAL - DO NOT DISTRIBUTE</h2>'+
            '</div>';
        })
    },
    
    header: {
        height: "4.2cm",
        contents: phantom.callback(function() {
            return '<div style="font-size: 12px;">'+
            '<div style="float:left;">'+
                'Run By '+ args[2] +'<br>'+
                '&ensp; On '+ dateString +
            '</div>'+
            '<div style="float:right;">'+
                'RPT_PPVA_SR'+
            '</div><div style="clear:both;"></div>'+
        '</div>'+
        '<div>'+
            '<h2 class="center" style="margin: 0;text-align:center;">Progress Report Supplement</h2>'+
        '</div>'+
        '<hr>'+
        '<div style="font-size: 14px;">'+
            '<strong>Project Name: '+ args[3] +'</strong>'+
        '</div>'+
        '<hr>'
        })
    }
};

window.setTimeout(function () {
    page.render(args[1],{format: 'pdf', quality: 100});
    phantom.exit();
}, 1000);
