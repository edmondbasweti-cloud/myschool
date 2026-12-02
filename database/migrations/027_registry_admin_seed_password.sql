USE ebas_registry;

UPDATE tenant_admins
SET password_hash = '$argon2id$v=19$m=65536,t=4,p=1$SnVBSUl1VXhXUXROOTh1Sw$P9cAWxVUCrbhPX9mU0Ti9Dxig1O4zUhkfWIHqscMbVw'
WHERE email = 'superadmin@ebassoft.com'
  AND password_hash = '$argon2id$v=19$m=65536,t=4,p=1$QWVQZ3dxekMzLmdkZ2hlNg$va2l3p2oyCOhiKdfrrsGzU9OXYmOlcGFuYOGOtcWjvM';
