var fs = require('fs'),
    args = require('system').args,
    data = {},
    page = require('webpage').create();

page.content = fs.read(args[1]);
try {
    data = JSON.parse(fs.read(args[2]));
} catch (e) {
    data = {};
}
page.paperSize = {
    format: 'A4',
    orientation: data.orientation || 'portrait',
    margin: data.margin || 0,
    footer: {
        height: data.footer ? data.footer.height || "0cm" : "0cm",
        contents: phantom.callback(function(pageNum, numPages) {
            if(data.footer && data.footer.contents) {
                var fn = new Function('return ' + data.footer.contents)();
                return fn(data, pageNum, numPages);
            }
            return '';
        })
    }
};

window.setTimeout(function () {
    page.render(args[1],{format: 'pdf', quality: '100'});
    phantom.exit();
}, 1000);
