	 $('document').ready(function(){
		/*$('body').on('blur', '#repass', function(){
			var pass=$('#pass').val().trim();
			var repass=$('#repass').val().trim();
			if(pass!=repass)
			{
				alert("password must match");
				$('#repass').val('');
			}
		});*/
		
		$('body').on('click', '#submit', function(){
			
			//var sponserid=$('#sponserid').val().trim();
			var pass=$('#pass').val().trim();
			var fullname=$('#fullname').val().trim();
			var email=$('#email').val().trim();
			var username=$('#username').val().trim();

			if(fullname=='' || email=='' || username=='')
					{
						alert("Please fill all fields");
						return false;
					}
					else
					if($('input[name="checkbox"]').prop('checked') == false){
						alert("please accept terms & condition");
						return false;
					}
		});
 		
		//check sponsor id
		$('body').on('blur', '#sponserid', function(){
			
			var sponserid=$('#sponserid').val().trim();
			if(sponserid!='')
			{
			$.ajax({
				type:"post",
				url:"checksponser.php",
				data:{sponserid:sponserid},
				success:function(data){
					if(data==0)
					{
						alert("sponser Id Not Exists or Not Active");
						$('#sponserid').val('');
						$('#sponsername').val('');
						document.getElementById('sponserid').style.border = '1px solid red';
						document.getElementById('sponsername').style.border = '1px solid red';
					}
					else{
						$('#sponsername').val(data);
						document.getElementById('sponserid').style.border = '1px solid green';
						document.getElementById('sponsername').style.border = '1px solid green';
					}
				}
				
			});
			}
		});
		//============check username==================
		$('body').on('blur', '#username', function(){
			var uname=$('#username').val().trim();
			//alert("ok");
			if(uname!='')
			{
			$.ajax({
				type:"post",
				url:"checkuser.php",
				data:{uname:uname},
				success:function(data){
					if(data==1)
					{
						var username=uname+"....username not available"
						alert(username);
						$('#username').val('');
						document.getElementById("username").style.borderColor = "red";
						
					}
					else{
						document.getElementById("username").style.borderColor = "green";
					}
				}
				
			});
			}
		});
		
	
		
		
		
		
	
		
		
		//============check mobile==================
// 		$('body').on('blur', '#mobile', function(){
// 			var mobile=$('#mobile').val().trim();
// 			//alert("ok");
// 			if(mobile!='')
// 			{
// 			$.ajax({
// 				type:"post",
// 				url:"checkmobile.php",
// 				data:{mobile:mobile},
// 				success:function(data){
// 					if(data==1)
// 					{
// 						alert("Mobile number used five times!!");
// 					}
					
// 				}
				
// 			});
// 			}
// 		});



   


        $('body').on('blur', '#email', function(){
			var email=$('#email').val().trim();
			if(email!='')
			{
			$.ajax({
				type:"post",
				url:"checkemail.php",
				data:{email:email},
				success:function(data){
					if(data==1)
					{
						alert("Email use three times!!");
					}
				}
				
			});
			}
		});
		
		
		
	});