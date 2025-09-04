/**
 * DEVELOPERS
 * ----------------------------------------------
 * SUMAN  THAPA - LEAD  (NEPALNME@GMAIL.COM)
 * ----------------------------------------------
 * - RUNA SIDDHI BAJRACHARYA
 * - RABIN BHANDARI
 * - SHIVA THAPA
 * - PRABHAT GURUNG
 * - KIRAN CHAULAGAIN
 * -----------------------------------------------
 * Created On: 5/29/2018
 *
 * THIS INTELLECTUAL PROPERTY IS COPYRIGHT Ⓒ 2018
 * ZEUSLOGIC, INC. ALL RIGHT RESERVED
 */
/**
 * DEVELOPERS
 * ----------------------------------------------
 * SUMAN  THAPA - LEAD  (NEPALNME@GMAIL.COM)
 * ----------------------------------------------
 * - RUNA BAJRACHARYA
 * - RABIN BHANDARI
 * - SHIVA THAPA
 * - PRABHAT GURUNG
 * - KIRAN CHAULAGAIN
 * -----------------------------------------------
 * Created On: 4/12/2018
 *
 * THIS INTELLECTUAL PROPERTY IS COPYRIGHT Ⓒ 2018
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
        top: '0cm',
        bottom: '0cm',
        left: '0.5cm',
        right: '0.5cm',
    },
    header: {
        height: "1.5cm",
        contents: phantom.callback(function (pageNum, numPages) {
            if (pageNum === 1) {
                // Header for the first page
                return '<img alt="" height="25px" width="80px" style="margin-left:-10px;" src="data:image/png;base64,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" />';
            } else {
                // Header for other pages
                return '<div style="display: flex; justify-content: space-between; align-items: center;">' +
                    '<div style="float: left;">' +
                    '<img alt="" height="25px" width="80px" style="margin-left:-10px;" src="data:image/png;base64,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" />' +
                    '</div>' +
                    '<div style="float: right; font-size: 14px;">contd...</div>' +
                    '</div>';
            }
        })
    },
    footer: {
        height: "1.5cm",
        contents: phantom.callback(function (pageNum, numPages) {
            return "<div style='width: 100%; text-transform: uppercase; text-align: center; font-family: Poppins, sans-serif; font-size: 12px; line-height: 11px; color: #153643;'><br><span style='float:right;font-size:11px;'>" + pageNum + " / " + numPages + "</span>" +
                "</div>";
        })
    }
};

window.setTimeout(function () {
    page.render(args[1], { format: 'pdf', quality: '100' });
    phantom.exit();
}, 1000);
