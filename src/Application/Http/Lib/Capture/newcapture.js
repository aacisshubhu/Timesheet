/**
 * DEVELOPERS
 * ----------------------------------------------
 * SUMAN  THAPA - LEAD  (NEPALNME@GMAIL.COM)
 * ----------------------------------------------
 * - RAKESH SHRESTHA
 * - BASANTA TAJPURIYA
 * - LEKHRAJ LIMBHU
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
    orientation: 'portrait',
    margin: {
        top: '0.5cm',
        bottom: '0.5cm',
        left: '1cm',
        right: '1cm',
    },
    footer: {
        height: "1cm",
    }
};

window.setTimeout(function () {
    page.render(args[1],{format: 'pdf', quality: '100'});
    phantom.exit();
}, 1000);
