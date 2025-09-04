/**
 * DEVELOPERS
 * ----------------------------------------------
 * SUMAN  THAPA - LEAD  (NEPALNME@GMAIL.COM)
 * ----------------------------------------------
 * - RAKESH SHRESTHA
 * - BASANTA TAJPURIYA
 * -----------------------------------------------
 * Created On: 2019
 *
 * THIS INTELLECTUAL PROPERTY IS COPYRIGHT Ⓒ 2019
 * ZEUSLOGIC, INC. ALL RIGHT RESERVED
 */
var fs = require('fs'),
    args = require('system').args,
    page = require('webpage').create();

page.content = fs.read(args[1]);

page.paperSize = {
    format: 'A4',
    orientation: 'landscape',
    margin: {
        top: '0.8cm',
        bottom: '0.8cm',
        left: '2cm',
        right: '2cm',
    },
    // footer: {
    //     height: "1cm",
    //     contents: phantom.callback(function(pageNum, numPages) {
    //         return "<span style='float:right;font-size:11px;'>" + pageNum + " / " + numPages + "</span>";
    //     })
    // }
};

window.setTimeout(function () {
    page.render(args[1],{format: 'pdf', quality: 100});
    phantom.exit();
}, 1000);
