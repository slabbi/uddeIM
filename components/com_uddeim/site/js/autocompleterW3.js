// ********************************************************************************************
// Title          udde Instant Messages (uddeIM)
// Description    Instant Messages System for Joomla 5
// Author         © 2007-2024 Stephan Slabihoud, v5 joomod.de
// License        This is free software and you may redistribute it under the GPL.
//                uddeIM comes with absolutely no warranty.
//                Use at your own risk. For details, see the license at
//                http://www.gnu.org/licenses/gpl.txt
//                Other licenses can be found in LICENSES folder.
//                Redistributing this file is only allowed when keeping the header unchanged.
// ********************************************************************************************


function autocomplete(inp, find, seperror='', sep=',', start=1) {
    /*the autocomplete function takes these arguments,
    the text field element, a function find(text, show) that looks for names and calls show(names),
    the seperator error string, the seperator and the start counter (letters).
    Call find with an empty text to stop a search that is still running*/
    
    var currentFocus;
    /*execute a function when someone writes in the text field:*/
    inp.addEventListener("input", function(e) {
            var val = this.value;
            var add = 0;
            /*close any already open lists of autocompleted values*/
            closeAllLists();
            currentFocus = -1;
            /*check if the correct seperator is used */
            var notsep = (sep == ',') ? ';' : ',';
            if (val.indexOf(notsep) > 0){
                alert(seperror);
            }
            if (val.indexOf(sep)) {
            var add = val.lastIndexOf(sep);
            val = val.substr(add+1);
            }
            /*a space after the separator is not a part of the name, but keep it in the field*/
            var space = add > 0 ? val.length - val.trimStart().length : 0;
            val = val.substr(space);
            find(val.length >= start ? val : "", function(names) {
                closeAllLists();
                if (names.length) showNames(names, val, add, space);
            });
    });
    function showNames(names, val, add, space) {
            /*create a DIV element that will contain the items (values):*/
            var a = document.createElement("DIV");
            a.setAttribute("id", inp.id + "_autocomplete-list");
            a.setAttribute("class", "autocomplete-items");
            /*append the DIV element as a child of the autocomplete container:*/
            inp.parentNode.appendChild(a);
            names.forEach(function(name) {
                    /*create a DIV element for each matching element:*/
                    var b = document.createElement("DIV");

                    /*make the matching letters bold, the database can also find a letter with an accent:*/
                    var from = Math.max(0, name.toUpperCase().indexOf(val.toUpperCase()));
                    var length = name.substr(from, val.length).toUpperCase() == val.toUpperCase() ? val.length : 0;
                    var match = document.createElement("STRONG");
                    match.textContent = name.substr(from, length);
                    b.append(name.substr(0, from), match, name.substr(from + length));

                    /*execute a function when someone clicks on the item value (DIV element):*/
                    b.addEventListener("click", function() {
                            /*insert the value for the autocomplete text field, after the names that are there already:*/
                            inp.value = (add ? inp.value.substr(0, add+1+space) : "") + name;
                            /*close the list of autocompleted values,
                            (or any other open lists of autocompleted values:*/
                            closeAllLists();
                    });
                    a.appendChild(b);
            });
    }
    /*execute a function presses a key on the keyboard:*/
    inp.addEventListener("keydown", function(e) {
            var x = document.getElementById(this.id + "_autocomplete-list");
            if (x) x = x.getElementsByTagName("div");
            if (e.keyCode == 40) {
                /*If the arrow DOWN key is pressed,
                increase the currentFocus variable:*/
                currentFocus++;
                /*and and make the current item more visible:*/
                addActive(x);
            } else if (e.keyCode == 38) { //up
                /*If the arrow UP key is pressed,
                decrease the currentFocus variable:*/
                currentFocus--;
                /*and and make the current item more visible:*/
                addActive(x);
            } else if (e.keyCode == 13) {
                /*If the ENTER key is pressed, prevent the form from being submitted,*/
                e.preventDefault();
                if (currentFocus > -1) {
                    /*and simulate a click on the "active" item:*/
                    if (x) x[currentFocus].click();
                }
            }
    });
    function addActive(x) {
        /*a function to classify an item as "active":*/
        if (!x || !x.length) return false;
        /*start by removing the "active" class on all items:*/
        removeActive(x);
        if (currentFocus >= x.length) currentFocus = 0;
        if (currentFocus < 0) currentFocus = (x.length - 1);
        /*add class "autocomplete-active":*/
        x[currentFocus].classList.add("autocomplete-active");
    }
    function removeActive(x) {
        /*a function to remove the "active" class from all autocomplete items:*/
        for (var i = 0; i < x.length; i++) {
            x[i].classList.remove("autocomplete-active");
        }
    }
    function closeAllLists(elmnt) {
        /*close all autocomplete lists in the document,
        except the one passed as an argument:*/
        var x = document.getElementsByClassName("autocomplete-items");
        for (var i = 0; i < x.length; i++) {
            if (elmnt != x[i] && elmnt != inp) {
            x[i].parentNode.removeChild(x[i]);
        }
    }
}
/*execute a function when someone clicks in the document:*/
document.addEventListener("click", function (e) {
        closeAllLists(e.target);
});
}
