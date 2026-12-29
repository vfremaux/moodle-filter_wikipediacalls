
function wf_openCallCheckWindow(wikiblockid, courseid, wwwroot) {
   win = window.open(wwwroot + '/filter/wikipediacalls/testWikipediaCalls.php?id=' + courseid + '&wikiblockid=' + wikiblockid, 'testcalls', 'width=600, height=600, resizable=yes, scrollbars=yes');
}
